<?php

declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1775036065ZenLayoutBgImgSize extends MigrationStep
{
    private const CONFIG_KEY = 'zen-layout-bg-img-size';

    private const ALLOWED_VALUES = [
        'auto',
        'cover',
        'contain',
        '100% auto',
        'auto 100%',
        '100% 100%',
    ];

    public function getCreationTimestamp(): int
    {
        return 1775036065;
    }

    public function update(Connection $connection): void
    {
        // get theme rows
        $rows = $connection->fetchAllAssociative("
            SELECT
                `id`,
                `config_values`,
                `base_config`,
                `parent_theme_id`
            FROM `theme`
            WHERE `theme_json` LIKE '%@zenitPlatformHorizon%'
        ");

        foreach ($rows as $row) {
            // get values as json per row
            $configValues = json_decode((string) ($row['config_values'] ?? ''), true);
            $baseConfig = json_decode((string) ($row['base_config'] ?? ''), true);

            if (!is_array($configValues)) {
                $configValues = [];
            }

            if (!is_array($baseConfig)) {
                $baseConfig = [];
            }

            $updated = false;

            // if child theme has old value in 'config_values'
            if (isset($configValues[self::CONFIG_KEY]) && is_array($configValues[self::CONFIG_KEY])) {
                $currentValue = $configValues[self::CONFIG_KEY]['value'] ?? null;

                if (is_string($currentValue) && !in_array($currentValue, self::ALLOWED_VALUES, true)) {
                    $configValues[self::CONFIG_KEY]['value'] = 'contain';
                    $updated = true;
                }
            }

            // if child theme has old value in 'base_config'
            if (!$updated && $row['parent_theme_id'] !== null && !array_key_exists(self::CONFIG_KEY, $configValues)) {
                $baseField = $baseConfig['fields'][self::CONFIG_KEY] ?? null;
                $baseValue = is_array($baseField) ? ($baseField['value'] ?? null) : null;

                if (is_string($baseValue) && !in_array($baseValue, self::ALLOWED_VALUES, true)) {
                    $configValues[self::CONFIG_KEY] = [
                        'value' => 'contain'
                    ];
                    $updated = true;
                }
            }

            if (!$updated) {
                continue;
            }

            $connection->update(
                'theme',
                [
                    'config_values' => json_encode($configValues),
                ],
                [
                    'id' => $row['id'],
                ]
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}