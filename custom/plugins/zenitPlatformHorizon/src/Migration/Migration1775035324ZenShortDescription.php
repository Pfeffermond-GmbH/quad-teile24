<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1775035324ZenShortDescription extends MigrationStep
{
    private const OLD_CONFIG_KEY = 'zen-product-listing-card-meta-description';
    private const NEW_CONFIG_KEY = 'zen-product-listing-card-short-description';

    public function getCreationTimestamp(): int
    {
        return 1775035324;
    }

    public function update(Connection $connection): void
    {
        // normal String replace if value exists in 'config_values'
        $connection->executeStatement(
            'UPDATE `theme`
            SET `config_values` = REPLACE(`config_values`, :oldKey, :newKey)
            WHERE `theme_json` LIKE :pluginLike
              AND `config_values` IS NOT NULL
              AND `config_values` LIKE :oldKeyLike',
            [
                'oldKey' => self::OLD_CONFIG_KEY,
                'newKey' => self::NEW_CONFIG_KEY,
                'pluginLike' => '%@zenitPlatformHorizon%',
                'oldKeyLike' => '%' . self::OLD_CONFIG_KEY . '%',
            ]
        );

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

            // do nothing if value already exists
            if (array_key_exists(self::NEW_CONFIG_KEY, $configValues)) {
                continue;
            }

            // get value with old key from base_config
            $baseConfigValue = $baseConfig['fields'][self::OLD_CONFIG_KEY] ?? null;

            if ($baseConfigValue === null) {
                continue;
            }

            $configValues[self::NEW_CONFIG_KEY] = $baseConfigValue;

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