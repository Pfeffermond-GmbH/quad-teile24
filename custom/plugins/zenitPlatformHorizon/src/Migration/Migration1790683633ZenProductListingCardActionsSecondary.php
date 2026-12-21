<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * The wishlist and quickview buttons on the product image used to follow the appearance of the
 * cart actions (`zen-product-listing-card-actions` / `-mobile`). They now have their own settings
 * `zen-product-listing-card-actions-secondary` / `-secondary-mobile`, which are derived from the
 * old values so the rendered result stays identical. Themes that never set the old values keep
 * the new theme.json defaults, which match the previous default behavior.
 *
 * @internal
 */
class Migration1790683633ZenProductListingCardActionsSecondary extends MigrationStep
{
    private const ACTIONS_KEY = 'zen-product-listing-card-actions';
    private const ACTIONS_MOBILE_KEY = 'zen-product-listing-card-actions-mobile';
    private const SECONDARY_KEY = 'zen-product-listing-card-actions-secondary';
    private const SECONDARY_MOBILE_KEY = 'zen-product-listing-card-actions-secondary-mobile';

    public function getCreationTimestamp(): int
    {
        return 1790683633;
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

            $isChildTheme = $row['parent_theme_id'] !== null;
            $updated = false;

            // never overwrite an existing theme-config override
            if (!array_key_exists(self::SECONDARY_KEY, $configValues)) {
                $actions = $this->resolveValue($configValues, $baseConfig, $isChildTheme, self::ACTIONS_KEY);

                if ($actions !== null) {
                    $configValues[self::SECONDARY_KEY] = ['value' => $actions === 'default' ? 'visible' : 'hover'];
                    $updated = true;
                }
            }

            if (!array_key_exists(self::SECONDARY_MOBILE_KEY, $configValues)) {
                $actionsMobile = $this->resolveValue($configValues, $baseConfig, $isChildTheme, self::ACTIONS_MOBILE_KEY);

                if ($actionsMobile !== null) {
                    $configValues[self::SECONDARY_MOBILE_KEY] = ['value' => $actionsMobile];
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

    /**
     * Resolves an explicitly set value from `config_values`, for child themes without an own
     * override from the inherited value in `base_config`.
     *
     * @param array<string, mixed> $configValues
     * @param array<string, mixed> $baseConfig
     */
    private function resolveValue(array $configValues, array $baseConfig, bool $isChildTheme, string $configKey): ?string
    {
        $field = $configValues[$configKey] ?? null;

        if (!is_array($field) && $isChildTheme) {
            $field = $baseConfig['fields'][$configKey] ?? null;
        }

        $value = is_array($field) ? ($field['value'] ?? null) : null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
