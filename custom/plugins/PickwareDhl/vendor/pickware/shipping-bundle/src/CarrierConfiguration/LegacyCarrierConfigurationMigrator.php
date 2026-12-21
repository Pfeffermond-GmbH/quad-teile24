<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ShippingBundle\CarrierConfiguration\Description\CarrierConfigurationDescription;
use Pickware\ShippingBundle\CustomsInformation\CarrierCustomsInformationField;
use function Pickware\ShopwareExtensionsBundle\VersionCheck\minimumShopwareVersion;

use Shopware\Core\Framework\Uuid\Uuid;

class LegacyCarrierConfigurationMigrator
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function migrateAllCarriers(): void
    {
        $carrierTechnicalNames = $this->connection->fetchFirstColumn(
            'SELECT `technical_name` FROM `pickware_shipping_carrier` WHERE `configuration_description` IS NOT NULL',
        );
        foreach ($carrierTechnicalNames as $carrierTechnicalName) {
            $this->migrateCarrier((string) $carrierTechnicalName);
        }
    }

    public function isCarrierMigrated(string $carrierTechnicalName): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM `pickware_shipping_carrier` WHERE `technical_name` = :carrierTechnicalName AND `central_configuration_migrated_at` IS NOT NULL',
            ['carrierTechnicalName' => $carrierTechnicalName],
        );
    }

    // Runs on every update of the carrier. Only the first migration takes over the system config values: later ones
    // remove what was written to the system config since, e.g. through the DAL by a user who may not configure carriers.
    public function migrateCarrier(string $carrierTechnicalName): void
    {
        $this->connection->transactional(function() use ($carrierTechnicalName): void {
            // The lock keeps two concurrent installations of the same carrier from migrating it twice.
            $carrier = $this->connection->fetchAssociative(
                <<<SQL
                    SELECT
                        `config_domain` AS `configDomain`,
                        `central_configuration_migrated_at` AS `migratedAt`,
                        `configuration_description` AS `configurationDescription`
                    FROM `pickware_shipping_carrier`
                    WHERE `technical_name` = :carrierTechnicalName
                    FOR UPDATE
                    SQL,
                ['carrierTechnicalName' => $carrierTechnicalName],
            );
            if ($carrier === false || $carrier['configurationDescription'] === null) {
                return;
            }

            $configurationDescription = CarrierConfigurationDescription::fromArray(Json::decodeToArray($carrier['configurationDescription']));
            if ($carrier['migratedAt'] === null) {
                $this->copySystemConfigValues($carrierTechnicalName, $carrier['configDomain'], $configurationDescription);
            }
            $this->connection->executeStatement(
                'DELETE FROM `system_config` WHERE `configuration_key` LIKE :keyPrefix',
                ['keyPrefix' => self::getKeyPrefix($carrier['configDomain'])],
            );
            $this->deleteNullValues($carrierTechnicalName);
            $this->dropSeededDefaultsOfUnconfiguredCarrier($carrierTechnicalName, $configurationDescription);
            $this->addMissingDefaultValuesOfConfiguredCarrier($carrierTechnicalName, $configurationDescription);
            if ($carrier['migratedAt'] === null) {
                $this->connection->executeStatement(
                    <<<SQL
                        UPDATE `pickware_shipping_carrier`
                        SET `central_configuration_migrated_at` = UTC_TIMESTAMP(3)
                        WHERE `technical_name` = :carrierTechnicalName
                        SQL,
                    ['carrierTechnicalName' => $carrierTechnicalName],
                );
            }
        });
    }

    /**
     * @param list<string> $previouslyDescribedFieldNames the fields the carrier described before its update
     */
    public function migrateCommonCustomsInformation(string $carrierTechnicalName, array $previouslyDescribedFieldNames): void
    {
        $this->connection->transactional(function() use ($carrierTechnicalName, $previouslyDescribedFieldNames): void {
            $configurationDescription = $this->connection->fetchOne(
                'SELECT `configuration_description` FROM `pickware_shipping_carrier` WHERE `technical_name` = :carrierTechnicalName FOR UPDATE',
                ['carrierTechnicalName' => $carrierTechnicalName],
            );
            // An unconfigured carrier starts without them, like with every other field.
            $isConfigured = (bool) $this->connection->fetchOne(
                'SELECT 1 FROM `pickware_shipping_carrier_configuration` WHERE `carrier_technical_name` = :carrierTechnicalName LIMIT 1',
                ['carrierTechnicalName' => $carrierTechnicalName],
            );
            if (!is_string($configurationDescription) || !$isConfigured) {
                return;
            }

            $addedFieldNames = array_diff(
                CarrierConfigurationDescription::fromArray(Json::decodeToArray($configurationDescription))->getFieldNames(),
                $previouslyDescribedFieldNames,
            );
            foreach (CarrierCustomsInformationField::cases() as $field) {
                if (in_array($field->value, $addedFieldNames, true)) {
                    $this->copyCommonShippingConfigValues($carrierTechnicalName, $field);
                }
            }
        });
    }

    private function copyCommonShippingConfigValues(string $carrierTechnicalName, CarrierCustomsInformationField $field): void
    {
        $commonShippingConfigValues = $this->connection->fetchAllAssociative(
            <<<SQL
                SELECT
                    `sales_channel_id` AS `salesChannelId`,
                    `configuration_value` AS `value`
                FROM `system_config`
                WHERE `configuration_key` = :configurationKey
                SQL,
            ['configurationKey' => $field->getCommonShippingConfigKey()],
        );
        foreach ($commonShippingConfigValues as $commonShippingConfigValue) {
            $isEmpty = in_array(Json::decodeToArray($commonShippingConfigValue['value'])['_value'] ?? null, [null, ''], true);
            // Shopware ignored an empty value of a sales channel and inherited the default one until 6.7.15.0.
            if ($isEmpty && ($commonShippingConfigValue['salesChannelId'] === null || !minimumShopwareVersion('6.7.15.0'))) {
                continue;
            }
            $this->connection->executeStatement(
                <<<SQL
                    INSERT INTO `pickware_shipping_carrier_configuration` (
                        `id`,
                        `carrier_technical_name`,
                        `sales_channel_id`,
                        `configuration_key`,
                        `configuration_value`,
                        `created_at`
                    ) VALUES (
                        :id,
                        :carrierTechnicalName,
                        :salesChannelId,
                        :field,
                        :value,
                        UTC_TIMESTAMP(3)
                    )
                    SQL,
                [
                    'id' => Uuid::randomBytes(),
                    'carrierTechnicalName' => $carrierTechnicalName,
                    'salesChannelId' => $commonShippingConfigValue['salesChannelId'],
                    'field' => $field->value,
                    'value' => $commonShippingConfigValue['value'],
                ],
            );
        }
    }

    private static function getKeyPrefix(string $configDomain): string
    {
        return addcslashes($configDomain, '%_\\') . '.%';
    }

    // Takes over only the values the carrier describes, not the leftovers of fields an earlier release had.
    private function copySystemConfigValues(
        string $carrierTechnicalName,
        string $configDomain,
        CarrierConfigurationDescription $configurationDescription,
    ): void {
        $this->connection->executeStatement(
            <<<SQL
                INSERT INTO `pickware_shipping_carrier_configuration` (
                    `id`,
                    `carrier_technical_name`,
                    `sales_channel_id`,
                    `configuration_key`,
                    `configuration_value`,
                    `created_at`,
                    `updated_at`
                )
                SELECT
                    `system_config`.`id`,
                    :carrierTechnicalName,
                    `system_config`.`sales_channel_id`,
                    SUBSTRING(`system_config`.`configuration_key`, :fieldOffset),
                    `system_config`.`configuration_value`,
                    `system_config`.`created_at`,
                    `system_config`.`updated_at`
                FROM `system_config`
                WHERE `system_config`.`configuration_key` LIKE :keyPrefix
                    AND NOT EXISTS (
                        SELECT 1
                        FROM `pickware_shipping_carrier_configuration` `existing`
                        WHERE `existing`.`carrier_technical_name` = :carrierTechnicalName
                            AND `existing`.`configuration_key` = SUBSTRING(`system_config`.`configuration_key`, :fieldOffset)
                            AND `existing`.`sales_channel_id` <=> `system_config`.`sales_channel_id`
                    )
                    AND SUBSTRING(`system_config`.`configuration_key`, :fieldOffset) IN (:fieldNames)
                SQL,
            [
                'carrierTechnicalName' => $carrierTechnicalName,
                'keyPrefix' => self::getKeyPrefix($configDomain),
                'fieldOffset' => mb_strlen($configDomain) + 2,
                'fieldNames' => $configurationDescription->getValueNames(),
            ],
            ['fieldNames' => ArrayParameterType::STRING],
        );
    }

    private function deleteNullValues(string $carrierTechnicalName): void
    {
        $this->connection->executeStatement(
            <<<SQL
                DELETE FROM `pickware_shipping_carrier_configuration`
                WHERE `carrier_technical_name` = :carrierTechnicalName
                    AND IFNULL(JSON_TYPE(JSON_EXTRACT(`configuration_value`, '$._value')), 'NULL') = 'NULL'
                SQL,
            ['carrierTechnicalName' => $carrierTechnicalName],
        );
    }

    private function dropSeededDefaultsOfUnconfiguredCarrier(
        string $carrierTechnicalName,
        CarrierConfigurationDescription $configurationDescription,
    ): void {
        $rows = $this->connection->fetchAllAssociative(
            <<<SQL
                SELECT
                    `sales_channel_id` IS NULL AS `isDefaultScope`,
                    `configuration_key` AS `field`,
                    `configuration_value` AS `value`
                FROM `pickware_shipping_carrier_configuration`
                WHERE `carrier_technical_name` = :carrierTechnicalName
                SQL,
            ['carrierTechnicalName' => $carrierTechnicalName],
        );
        if (count(array_filter($rows, fn(array $row) => !$row['isDefaultScope'])) > 0) {
            return;
        }
        $values = [];
        foreach ($rows as $row) {
            $values[$row['field']] = Json::decodeToArray($row['value'])['_value'] ?? null;
        }

        if ($configurationDescription->consistsOnlyOfDefaultValues($values)) {
            $this->connection->executeStatement(
                'DELETE FROM `pickware_shipping_carrier_configuration` WHERE `carrier_technical_name` = :carrierTechnicalName',
                ['carrierTechnicalName' => $carrierTechnicalName],
            );
        }
    }

    // Like Shopware does for a plugin's configuration on update, fields added since the carrier was configured start
    // from their default values, because the system config values seeded for them were removed above.
    private function addMissingDefaultValuesOfConfiguredCarrier(
        string $carrierTechnicalName,
        CarrierConfigurationDescription $configurationDescription,
    ): void {
        $rows = $this->connection->fetchAllAssociative(
            <<<SQL
                SELECT
                    `sales_channel_id` IS NULL AS `isDefaultScope`,
                    `configuration_key` AS `field`
                FROM `pickware_shipping_carrier_configuration`
                WHERE `carrier_technical_name` = :carrierTechnicalName
                SQL,
            ['carrierTechnicalName' => $carrierTechnicalName],
        );
        if ($rows === []) {
            return;
        }

        $fieldsOfDefaultScope = array_column(array_filter($rows, fn(array $row) => (bool) $row['isDefaultScope']), 'field');
        $missingDefaultValues = array_diff_key(
            $configurationDescription->getDefaultValues(),
            array_flip($fieldsOfDefaultScope),
        );
        foreach ($missingDefaultValues as $field => $value) {
            $this->connection->executeStatement(
                <<<SQL
                    INSERT INTO `pickware_shipping_carrier_configuration` (
                        `id`,
                        `carrier_technical_name`,
                        `sales_channel_id`,
                        `configuration_key`,
                        `configuration_value`,
                        `created_at`
                    ) VALUES (
                        :id,
                        :carrierTechnicalName,
                        NULL,
                        :field,
                        :value,
                        UTC_TIMESTAMP(3)
                    )
                    SQL,
                [
                    'id' => Uuid::randomBytes(),
                    'carrierTechnicalName' => $carrierTechnicalName,
                    'field' => (string) $field,
                    'value' => Json::stringify(['_value' => $value]),
                ],
            );
        }
    }
}
