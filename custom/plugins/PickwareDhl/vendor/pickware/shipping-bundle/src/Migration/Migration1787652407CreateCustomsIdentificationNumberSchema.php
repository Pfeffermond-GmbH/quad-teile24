<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Migration;

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\Sql\SqlUuid;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1787652407CreateCustomsIdentificationNumberSchema extends MigrationStep
{
    private const LEGACY_SENDER_CUSTOMS_REFERENCE_CONFIG_KEY = 'PickwareShippingBundle.common.senderAddressCustomsReference';
    private const LEGACY_SENDER_COUNTRY_ISO_CONFIG_KEY = 'PickwareShippingBundle.common.senderAddressCountryIso';

    public function getCreationTimestamp(): int
    {
        return 1787652407;
    }

    public function update(Connection $connection): void
    {
        $this->createSchema($connection);
        $this->copyLegacySenderCustomsReferences($connection);
        $this->copyLegacyShippingMethodConfigCustomsReferences($connection, 'alternative_sender', 'alternativeSenderAddress');
        $this->copyLegacyShippingMethodConfigCustomsReferences($connection, 'importer_of_records', 'importerOfRecordsAddress');
    }

    public function updateDestructive(Connection $connection): void {}

    private function createSchema(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_customs_identification_number` (
                    `id` BINARY(16) NOT NULL,
                    `type` VARCHAR(255) NOT NULL,
                    `issuer_country_iso_code` CHAR(2) NOT NULL,
                    `number` VARCHAR(255) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_customs_identification_number.tuple`
                        (`type`, `issuer_country_iso_code`, `number`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_sender_customs_identification_number` (
                    `id` BINARY(16) NOT NULL,
                    `customs_identification_number_id` BINARY(16) NOT NULL,
                    `sales_channel_id` BINARY(16) NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_sender_customs_id_number.number_sales_channel`
                        (`customs_identification_number_id`, `sales_channel_id`),
                    CONSTRAINT `fk.pw_shipping_sender_customs_id_number.number`
                        FOREIGN KEY (`customs_identification_number_id`)
                        REFERENCES `pickware_shipping_customs_identification_number` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk.pw_shipping_sender_customs_id_number.sales_channel`
                        FOREIGN KEY (`sales_channel_id`)
                        REFERENCES `sales_channel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_shipping_method_customs_identification_number` (
                    `id` BINARY(16) NOT NULL,
                    `customs_identification_number_id` BINARY(16) NOT NULL,
                    `shipping_method_config_id` BINARY(16) NOT NULL,
                    `address_role` VARCHAR(255) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_smc_customs_id_number.number_config_role`
                        (`customs_identification_number_id`, `shipping_method_config_id`, `address_role`),
                    CONSTRAINT `fk.pw_shipping_smc_customs_id_number.number`
                        FOREIGN KEY (`customs_identification_number_id`)
                        REFERENCES `pickware_shipping_customs_identification_number` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk.pw_shipping_smc_customs_id_number.shipping_method_config`
                        FOREIGN KEY (`shipping_method_config_id`)
                        REFERENCES `pickware_shipping_shipping_method_config` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_customer_customs_identification_number` (
                    `id` BINARY(16) NOT NULL,
                    `customs_identification_number_id` BINARY(16) NOT NULL,
                    `customer_id` BINARY(16) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_customer_customs_id_number.number_customer`
                        (`customs_identification_number_id`, `customer_id`),
                    CONSTRAINT `fk.pw_shipping_customer_customs_id_number.number`
                        FOREIGN KEY (`customs_identification_number_id`)
                        REFERENCES `pickware_shipping_customs_identification_number` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk.pw_shipping_customer_customs_id_number.customer`
                        FOREIGN KEY (`customer_id`)
                        REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    private function copyLegacySenderCustomsReferences(Connection $connection): void
    {
        $uuid = SqlUuid::UUID_V4_GENERATION;
        $legacyNumbers = <<<SQL
            SELECT
                `config`.`sales_channel_id`,
                TRIM(JSON_UNQUOTE(JSON_EXTRACT(`config`.`configuration_value`, '$._value'))) AS `number`,
                UPPER(TRIM(JSON_UNQUOTE(JSON_EXTRACT(
                    COALESCE(`sales_channel_country`.`configuration_value`, `global_country`.`configuration_value`),
                    '$._value'
                )))) AS `issuer_country_iso_code`
            FROM `system_config` AS `config`
            LEFT JOIN `system_config` AS `sales_channel_country`
                ON `sales_channel_country`.`configuration_key` = :countryConfigKey
                AND `sales_channel_country`.`sales_channel_id` <=> `config`.`sales_channel_id`
            LEFT JOIN `system_config` AS `global_country`
                ON `global_country`.`configuration_key` = :countryConfigKey
                AND `global_country`.`sales_channel_id` IS NULL
            WHERE `config`.`configuration_key` = :numberConfigKey
            SQL;
        $parameters = [
            'numberConfigKey' => self::LEGACY_SENDER_CUSTOMS_REFERENCE_CONFIG_KEY,
            'countryConfigKey' => self::LEGACY_SENDER_COUNTRY_ISO_CONFIG_KEY,
        ];

        $connection->executeStatement(
            <<<SQL
                INSERT IGNORE INTO `pickware_shipping_customs_identification_number`
                    (`id`, `type`, `issuer_country_iso_code`, `number`, `created_at`)
                SELECT {$uuid}, 'other', `legacy`.`issuer_country_iso_code`, `legacy`.`number`, UTC_TIMESTAMP(3)
                FROM ({$legacyNumbers}) AS `legacy`
                WHERE {$this->isConvertibleLegacyNumber()}
                SQL,
            $parameters,
        );
        $connection->executeStatement(
            <<<SQL
                INSERT INTO `pickware_shipping_sender_customs_identification_number`
                    (`id`, `customs_identification_number_id`, `sales_channel_id`, `created_at`)
                SELECT {$uuid}, `number`.`id`, `legacy`.`sales_channel_id`, UTC_TIMESTAMP(3)
                FROM ({$legacyNumbers}) AS `legacy`
                INNER JOIN `pickware_shipping_customs_identification_number` AS `number`
                    ON `number`.`type` = 'other'
                    AND `number`.`issuer_country_iso_code` = `legacy`.`issuer_country_iso_code`
                    AND `number`.`number` = `legacy`.`number`
                WHERE {$this->isConvertibleLegacyNumber()}
                    AND NOT EXISTS (
                        SELECT 1
                        FROM `pickware_shipping_sender_customs_identification_number` AS `existing`
                        WHERE `existing`.`customs_identification_number_id` = `number`.`id`
                            AND `existing`.`sales_channel_id` <=> `legacy`.`sales_channel_id`
                    )
                SQL,
            $parameters,
        );
    }

    private function copyLegacyShippingMethodConfigCustomsReferences(
        Connection $connection,
        string $addressRole,
        string $addressKey,
    ): void {
        $uuid = SqlUuid::UUID_V4_GENERATION;
        $legacyNumbers = <<<SQL
            SELECT
                `config`.`id` AS `shipping_method_config_id`,
                TRIM(JSON_UNQUOTE(JSON_EXTRACT(`config`.`address_configuration`, :numberJsonPath))) AS `number`,
                UPPER(TRIM(JSON_UNQUOTE(JSON_EXTRACT(`config`.`address_configuration`, :countryJsonPath)))) AS `issuer_country_iso_code`
            FROM `pickware_shipping_shipping_method_config` AS `config`
            SQL;
        $parameters = [
            'numberJsonPath' => sprintf('$.%s.customsReference', $addressKey),
            'countryJsonPath' => sprintf('$.%s.countryIso', $addressKey),
            'addressRole' => $addressRole,
        ];

        $connection->executeStatement(
            <<<SQL
                INSERT IGNORE INTO `pickware_shipping_customs_identification_number`
                    (`id`, `type`, `issuer_country_iso_code`, `number`, `created_at`)
                SELECT {$uuid}, 'other', `legacy`.`issuer_country_iso_code`, `legacy`.`number`, UTC_TIMESTAMP(3)
                FROM ({$legacyNumbers}) AS `legacy`
                WHERE {$this->isConvertibleLegacyNumber()}
                SQL,
            $parameters,
        );
        $connection->executeStatement(
            <<<SQL
                INSERT INTO `pickware_shipping_shipping_method_customs_identification_number`
                    (`id`, `customs_identification_number_id`, `shipping_method_config_id`, `address_role`, `created_at`)
                SELECT {$uuid}, `number`.`id`, `legacy`.`shipping_method_config_id`, :addressRole, UTC_TIMESTAMP(3)
                FROM ({$legacyNumbers}) AS `legacy`
                INNER JOIN `pickware_shipping_customs_identification_number` AS `number`
                    ON `number`.`type` = 'other'
                    AND `number`.`issuer_country_iso_code` = `legacy`.`issuer_country_iso_code`
                    AND `number`.`number` = `legacy`.`number`
                WHERE {$this->isConvertibleLegacyNumber()}
                    AND NOT EXISTS (
                        SELECT 1
                        FROM `pickware_shipping_shipping_method_customs_identification_number` AS `existing`
                        WHERE `existing`.`customs_identification_number_id` = `number`.`id`
                            AND `existing`.`shipping_method_config_id` = `legacy`.`shipping_method_config_id`
                            AND `existing`.`address_role` = :addressRole
                    )
                SQL,
            $parameters,
        );
    }

    private function isConvertibleLegacyNumber(): string
    {
        return <<<SQL
            COALESCE(`legacy`.`number`, '') NOT IN ('', 'null')
                AND CHAR_LENGTH(COALESCE(`legacy`.`issuer_country_iso_code`, '')) = 2
            SQL;
    }
}
