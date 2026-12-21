<?php

declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1775035468ZenProductMediaConfig extends MigrationStep
{
    private const CONFIG_KEYS = [
        'zen-product-listing-card-img-padding' => 'zen-product-media-ratio',
        'zen-product-listing-card-img-width' => 'zen-product-media-width',
        'zen-product-listing-card-img-height' => 'zen-product-media-height',
        'zen-product-listing-card-img-bg' => 'zen-product-media-bg',
        'zen-product-listing-card-img-color-overlay' => 'zen-product-media-color-overlay',
    ];

    public function getCreationTimestamp(): int
    {
        return 1775035468;
    }

    public function update(Connection $connection): void
    {
        // normal String replace if value exists in 'config_values'
        foreach (self::CONFIG_KEYS as $oldConfigKey => $newConfigKey) {
            $connection->executeStatement(
                'UPDATE `theme`
                SET `config_values` = REPLACE(`config_values`, :oldKey, :newKey)
                WHERE `theme_json` LIKE :pluginLike
                  AND `config_values` IS NOT NULL
                  AND `config_values` LIKE :oldKeyLike',
                [
                    'oldKey' => $oldConfigKey,
                    'newKey' => $newConfigKey,
                    'pluginLike' => '%@zenitPlatformHorizon%',
                    'oldKeyLike' => '%' . $oldConfigKey . '%',
                ]
            );
        }

        // get rows from all child themes (parent not needed because base_config will be updated)
        $rows = $connection->fetchAllAssociative("
            SELECT
                `id`,
                `config_values`,
                `base_config`
            FROM `theme`
            WHERE `theme_json` LIKE '%@zenitPlatformHorizon%'
              AND `parent_theme_id` IS NOT NULL
        ");

        foreach ($rows as $row) {
            // get values as json per row
            $configValues = json_decode((string) ($row['config_values'] ?? ''), true);
            $baseConfig = json_decode((string) ($row['base_config'] ?? ''), true);

            if (!is_array($configValues)) {
                $configValues = [];
            }

            if (!is_array($baseConfig)) {
                continue;
            }

            $updated = false;

            foreach (self::CONFIG_KEYS as $oldConfigKey => $newConfigKey) {
                // do nothing if value already exists
                if (array_key_exists($newConfigKey, $configValues)) {
                    continue;
                }

                // get value with old key from base_config
                $baseConfigValue = $baseConfig['fields'][$oldConfigKey] ?? null;

                if ($baseConfigValue === null) {
                    continue;
                }

                $configValues[$newConfigKey] = $baseConfigValue;
                $updated = true;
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