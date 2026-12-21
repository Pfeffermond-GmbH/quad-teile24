<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Migration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Migration\MigrationStep;

// Pickware DHL 3.25.0 saved labels in the page format DHL reported instead of the A5 page format printers are assigned
// to. Labels only have other page formats since then.
class Migration1793184001SaveDhlLabelsOfVersion3250InTheA5PageFormat extends MigrationStep
{
    private const PAGE_FORMAT_IDS_OF_VERSION_3_25_0 = [
        'dhl_a4',
        'dhl_thermal_103x199',
        'dhl_thermal_103x150',
        'dhl_100x70',
    ];
    private const PAGE_FORMAT_IDS_BY_LABEL_PRINT_FORMAT = [
        'A4' => 'dhl_a4',
        '910-300-600' => 'dhl_thermal_103x199',
        '910-300-400' => 'dhl_thermal_103x150',
    ];

    public function getCreationTimestamp(): int
    {
        return 1793184001;
    }

    public function update(Connection $connection): void
    {
        // A label whose format is selected in Pickware has the page format of that selection.
        $selectedPageFormatIds = array_map(
            fn(string $configurationValue) => self::PAGE_FORMAT_IDS_BY_LABEL_PRINT_FORMAT[Json::decodeToArray($configurationValue)['_value'] ?? ''] ?? null,
            $connection->fetchFirstColumn(
                'SELECT `configuration_value` FROM `system_config` WHERE `configuration_key` = \'PickwareDhl.dhl.labelPrintFormat\'',
            ),
        );
        $pageFormatIdsToConvert = array_values(array_diff(self::PAGE_FORMAT_IDS_OF_VERSION_3_25_0, $selectedPageFormatIds));
        if ($pageFormatIdsToConvert === []) {
            return;
        }

        $connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_document`
                SET
                    `page_format` = :pageFormat,
                    `orientation` = 'portrait',
                    `updated_at` = UTC_TIMESTAMP(3)
                WHERE
                    `document_type_technical_name` IN ('shipping_label', 'return_label')
                    AND JSON_UNQUOTE(JSON_EXTRACT(`page_format`, '$.id')) IN (:pageFormatIdsToConvert)
                SQL,
            [
                'pageFormat' => '{"description":"DHL Label A5","size":{"width":{"value":0.149,"unit":"m"},"height":{"value":0.21,"unit":"m"}},"id":"dhl_a5"}',
                'pageFormatIdsToConvert' => $pageFormatIdsToConvert,
            ],
            ['pageFormatIdsToConvert' => ArrayParameterType::STRING],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
