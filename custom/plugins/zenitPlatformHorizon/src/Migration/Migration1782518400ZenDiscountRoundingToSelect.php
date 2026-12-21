<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1782518400ZenDiscountRoundingToSelect extends MigrationStep
{
    private const CONFIG_KEY = 'zen-product-details-price-discount-rounded';

    public function getCreationTimestamp(): int
    {
        return 1782518400;
    }

    public function update(Connection $connection): void
    {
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
            $configValues = json_decode((string) ($row['config_values'] ?? ''), true);
            $baseConfig = json_decode((string) ($row['base_config'] ?? ''), true);

            if (!is_array($configValues)) {
                $configValues = [];
            }

            if (!is_array($baseConfig)) {
                $baseConfig = [];
            }

            $updated = false;

            // migrate explicit value in config_values (child theme or directly saved theme)
            if (isset($configValues[self::CONFIG_KEY]) && is_array($configValues[self::CONFIG_KEY])) {
                $current = $configValues[self::CONFIG_KEY]['value'] ?? null;

                if (is_bool($current)) {
                    $configValues[self::CONFIG_KEY]['value'] = $current ? 'floor' : 'none';
                    $updated = true;
                }
            }

            // migrate parent default stored in base_config (child themes without own override)
            if (!$updated && $row['parent_theme_id'] !== null && !array_key_exists(self::CONFIG_KEY, $configValues)) {
                $baseField = $baseConfig['fields'][self::CONFIG_KEY] ?? null;
                $baseValue = is_array($baseField) ? ($baseField['value'] ?? null) : null;

                if (is_bool($baseValue) && $baseValue === true) {
                    $configValues[self::CONFIG_KEY] = ['value' => 'floor'];
                    $updated = true;
                }
            }

            if (!$updated) {
                continue;
            }

            $connection->update(
                'theme',
                ['config_values' => json_encode($configValues)],
                ['id' => $row['id']]
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
