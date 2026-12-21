<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Backfill;

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\Sql\SqlUuid;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Runs asynchronously in bounded chunks instead of as a migration so large catalogs do not block the plugin update.
 * The walk state lives in the self-chaining {@see CountrySpecificTariffNumberBackfillMessage}; only the completion
 * flag is persisted in the system config so install/update triggers know when nothing is left to do.
 */
class CountrySpecificTariffNumberBackfillService
{
    public const CHUNK_SIZE = 250_000;
    public const COMPLETE_CONFIG_KEY = 'PickwareShippingBundle.config.countrySpecificTariffNumberBackfillComplete';
    private const TARIFF_NUMBER_JSON_PATH = '$.' . CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_TARIFF_NUMBER;
    private const TARIFF_NUMBER_VALUE = 'JSON_UNQUOTE(JSON_EXTRACT(`product_translation`.`custom_fields`, \'' . self::TARIFF_NUMBER_JSON_PATH . '\'))';

    // JSON_UNQUOTE() turns a JSON null into the string 'null', so cleared custom fields need a JSON_TYPE() filter.
    private const TARIFF_NUMBER_IS_SET = 'JSON_TYPE(JSON_EXTRACT(`product_translation`.`custom_fields`, \'' . self::TARIFF_NUMBER_JSON_PATH . '\')) != \'NULL\'
        AND JSON_UNQUOTE(JSON_EXTRACT(`product_translation`.`custom_fields`, \'' . self::TARIFF_NUMBER_JSON_PATH . '\')) != \'\'';

    public function __construct(
        private readonly Connection $connection,
        private readonly SystemConfigService $systemConfigService,
    ) {}

    public function isComplete(): bool
    {
        return (bool) $this->systemConfigService->get(self::COMPLETE_CONFIG_KEY);
    }

    public function backfillNextChunk(
        ?string $afterProductId = null,
        int $chunkSize = self::CHUNK_SIZE,
    ): CountrySpecificTariffNumberBackfillChunkResult {
        $parameters = [
            'systemLanguageId' => Uuid::fromHexToBytes(Defaults::LANGUAGE_SYSTEM),
            'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
        ];
        $cursorCondition = '';
        if ($afterProductId !== null) {
            $cursorCondition = 'AND `product_translation`.`product_id` > :cursor';
            $parameters['cursor'] = Uuid::fromHexToBytes($afterProductId);
        }

        // Advance the cursor by a fixed product count regardless of tariff number presence to keep chunks evenly sized.
        $chunkEndBytes = $this->connection->fetchOne(
            'SELECT `product_translation`.`product_id`
            FROM `product_translation`
            WHERE `product_translation`.`language_id` = :systemLanguageId
                AND `product_translation`.`product_version_id` = :liveVersionId
                ' . $cursorCondition . '
            ORDER BY `product_translation`.`product_id`
            LIMIT 1 OFFSET ' . ($chunkSize - 1),
            $parameters,
        );

        $chunkEndCondition = '';
        if ($chunkEndBytes !== false) {
            $chunkEndCondition = 'AND `product_translation`.`product_id` <= :chunkEnd';
            $parameters['chunkEnd'] = $chunkEndBytes;
        }

        $insertedRows = (int) $this->connection->executeStatement(
            'INSERT IGNORE INTO `pickware_shipping_country_specific_tariff_number`
                (`id`, `product_id`, `product_version_id`, `country_iso_code`, `tariff_number`, `created_at`)
            SELECT
                ' . SqlUuid::UUID_V4_GENERATION . ',
                `product_translation`.`product_id`,
                `product_translation`.`product_version_id`,
                \'\',
                ' . self::TARIFF_NUMBER_VALUE . ',
                UTC_TIMESTAMP(3)
            FROM `product_translation`
            WHERE `product_translation`.`language_id` = :systemLanguageId
                AND `product_translation`.`product_version_id` = :liveVersionId
                ' . $cursorCondition . '
                ' . $chunkEndCondition . '
                AND ' . self::TARIFF_NUMBER_IS_SET,
            $parameters,
        );

        return new CountrySpecificTariffNumberBackfillChunkResult(
            insertedRows: $insertedRows,
            lastProductId: $chunkEndBytes !== false ? Uuid::fromBytesToHex($chunkEndBytes) : null,
        );
    }

    // Fills defaults the cursor walk cannot reach (products inserted below the cursor while the walk was running).
    public function fillNextGapChunk(): int
    {
        return (int) $this->connection->executeStatement(
            'INSERT IGNORE INTO `pickware_shipping_country_specific_tariff_number`
                (`id`, `product_id`, `product_version_id`, `country_iso_code`, `tariff_number`, `created_at`)
            SELECT
                ' . SqlUuid::UUID_V4_GENERATION . ',
                `product_translation`.`product_id`,
                `product_translation`.`product_version_id`,
                \'\',
                ' . self::TARIFF_NUMBER_VALUE . ',
                UTC_TIMESTAMP(3)
            FROM `product_translation`
            LEFT JOIN `pickware_shipping_country_specific_tariff_number`
                ON `pickware_shipping_country_specific_tariff_number`.`product_id` = `product_translation`.`product_id`
                AND `pickware_shipping_country_specific_tariff_number`.`product_version_id` = `product_translation`.`product_version_id`
                AND `pickware_shipping_country_specific_tariff_number`.`country_iso_code` = \'\'
            WHERE `product_translation`.`language_id` = :systemLanguageId
                AND `product_translation`.`product_version_id` = :liveVersionId
                AND `pickware_shipping_country_specific_tariff_number`.`id` IS NULL
                AND ' . self::TARIFF_NUMBER_IS_SET . '
            LIMIT ' . self::CHUNK_SIZE,
            [
                'systemLanguageId' => Uuid::fromHexToBytes(Defaults::LANGUAGE_SYSTEM),
                'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
            ],
        );
    }

    public function markComplete(): void
    {
        $this->systemConfigService->set(self::COMPLETE_CONFIG_KEY, true);
    }
}
