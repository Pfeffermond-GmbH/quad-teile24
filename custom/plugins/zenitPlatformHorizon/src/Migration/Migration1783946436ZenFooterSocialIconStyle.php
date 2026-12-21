<?php

declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * The social media "Icon style" used to be a plugin config.. It now lives in the
 * theme config as `zen-footer-social-icon-style`, next to the other footer social
 * settings, consistent with the other "*-style" display switches of the theme.
 *
 * Note: if a single theme is shared across multiple sales channels that had *different*
 * values, the first sales-channel-specific value wins (global as fallback). This edge
 * case is rare and can be corrected in the theme manager afterwards.
 *
 * Alongside the style itself, the icon-badge colors (only rendered for the "square"/
 * "round" styles) used to be sourced from the generic `zen-footer-social-column-color` /
 * `-hover-color` text colors, with rest/hover roles effectively swapped for the icon
 * foreground. That swap is how a working icon badge was achieved before the dedicated
 * `-icon-bg` / `-icon-hover-bg` variables existed - including for installs that never
 * touched `color` / `hover-color` and just got the swapped theme.json defaults. Now that
 * `color` / `hover-color` are used straight (no more swap), every theme with a non-default
 * icon style - customized or not - is migrated so the rendered result stays identical;
 * only themes that never left the "default" (no-badge) icon style are unaffected.
 */
class Migration1783946436ZenFooterSocialIconStyle extends MigrationStep
{
    private const SYSTEM_CONFIG_KEY = 'zenitPlatformHorizon.config.socialIconStyle';
    private const THEME_CONFIG_KEY = 'zen-footer-social-icon-style';
    private const DEFAULT_VALUE = 'default';

    private const COLOR_CONFIG_KEY = 'zen-footer-social-column-color';
    private const HOVER_COLOR_CONFIG_KEY = 'zen-footer-social-column-hover-color';
    private const ICON_BG_CONFIG_KEY = 'zen-footer-social-column-icon-bg';
    private const ICON_HOVER_BG_CONFIG_KEY = 'zen-footer-social-column-icon-hover-bg';

    // theme.json defaults of COLOR_CONFIG_KEY / HOVER_COLOR_CONFIG_KEY at the time of this migration
    private const COLOR_DEFAULT = '$sw-text-color';
    private const HOVER_COLOR_DEFAULT = '$sw-color-brand-primary';

    public function getCreationTimestamp(): int
    {
        return 1783946436;
    }

    public function update(Connection $connection): void
    {
        $styleBySalesChannel = $this->readStyleConfig($connection);

        // nothing was ever configured -> theme.json default ("default") already matches
        if ($styleBySalesChannel === []) {
            return;
        }

        $rows = $connection->fetchAllAssociative("
            SELECT
                LOWER(HEX(t.`id`)) AS theme_hex,
                t.`id` AS theme_id,
                t.`config_values` AS config_values,
                t.`base_config` AS base_config,
                t.`parent_theme_id` AS parent_theme_id,
                LOWER(HEX(tsc.`sales_channel_id`)) AS sales_channel_hex
            FROM `theme` t
            INNER JOIN `theme_sales_channel` tsc ON tsc.`theme_id` = t.`id`
            WHERE t.`theme_json` LIKE '%@zenitPlatformHorizon%'
        ");

        // group assigned sales channels per theme
        $themes = [];
        foreach ($rows as $row) {
            $hex = $row['theme_hex'];

            if (!isset($themes[$hex])) {
                $themes[$hex] = [
                    'id' => $row['theme_id'],
                    'config_values' => $row['config_values'],
                    'base_config' => $row['base_config'],
                    'is_child' => $row['parent_theme_id'] !== null,
                    'sales_channels' => [],
                ];
            }

            if ($row['sales_channel_hex'] !== null) {
                $themes[$hex]['sales_channels'][] = $row['sales_channel_hex'];
            }
        }

        $globalValue = $styleBySalesChannel['global'] ?? null;

        foreach ($themes as $theme) {
            $value = $this->resolveStyle($theme['sales_channels'], $styleBySalesChannel, $globalValue);

            // only relevant for the icon-badge styles - "default" never rendered the affected CSS
            if ($value === null || $value === self::DEFAULT_VALUE) {
                continue;
            }

            $configValues = json_decode((string)($theme['config_values'] ?? ''), true);

            if (!is_array($configValues)) {
                $configValues = [];
            }

            $changed = false;

            // never overwrite an existing theme-config override
            if (!array_key_exists(self::THEME_CONFIG_KEY, $configValues)) {
                $configValues[self::THEME_CONFIG_KEY] = ['value' => $value];
                $changed = true;
            }

            $baseConfig = json_decode((string)($theme['base_config'] ?? ''), true);

            if (!is_array($baseConfig)) {
                $baseConfig = [];
            }

            if ($this->migrateSocialIconColors($configValues, $baseConfig, $theme['is_child'])) {
                $changed = true;
            }

            if (!$changed) {
                continue;
            }

            $connection->update(
                'theme',
                [
                    'config_values' => json_encode($configValues),
                ],
                [
                    'id' => $theme['id'],
                ]
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    /**
     * Translates the (possibly never touched) `color` / `hover-color` values into the new
     * `icon-bg` / `icon-hover-bg` / `color` / `hover-color` combination, so a theme with a
     * non-default icon style keeps rendering identically after the update - regardless of
     * whether `color` / `hover-color` were ever explicitly overridden.
     *
     * For a child theme (database copy via the Theme Manager), an own `color` / `hover-color`
     * override may not exist even though the *parent* theme has one - falling back straight to
     * the static theme.json default would silently drop the parent's customization here. So for
     * child themes the effective value is resolved via `base_config` first (which reflects the
     * inherited value, see the other migrations in this plugin that do the same), and only the
     * static default is used as a last resort.
     *
     * @param array<string, mixed> $configValues
     * @param array<string, mixed> $baseConfig
     */
    private function migrateSocialIconColors(array &$configValues, array $baseConfig, bool $isChildTheme): bool
    {
        // never overwrite an existing theme-config override
        if (
            array_key_exists(self::ICON_BG_CONFIG_KEY, $configValues)
            || array_key_exists(self::ICON_HOVER_BG_CONFIG_KEY, $configValues)
        ) {
            return false;
        }

        $oldColor = $configValues[self::COLOR_CONFIG_KEY]['value']
            ?? $this->resolveInheritedColor($isChildTheme, $baseConfig, self::COLOR_CONFIG_KEY)
            ?? self::COLOR_DEFAULT;
        $oldHoverColor = $configValues[self::HOVER_COLOR_CONFIG_KEY]['value']
            ?? $this->resolveInheritedColor($isChildTheme, $baseConfig, self::HOVER_COLOR_CONFIG_KEY)
            ?? self::HOVER_COLOR_DEFAULT;

        $configValues[self::ICON_BG_CONFIG_KEY] = ['value' => $oldColor];
        $configValues[self::ICON_HOVER_BG_CONFIG_KEY] = ['value' => $oldHoverColor];
        $configValues[self::COLOR_CONFIG_KEY] = ['value' => $oldHoverColor];
        $configValues[self::HOVER_COLOR_CONFIG_KEY] = ['value' => $oldColor];

        return true;
    }

    /**
     * @param array<string, mixed> $baseConfig
     */
    private function resolveInheritedColor(bool $isChildTheme, array $baseConfig, string $configKey): ?string
    {
        if (!$isChildTheme) {
            return null;
        }

        $field = $baseConfig['fields'][$configKey] ?? null;
        $value = is_array($field) ? ($field['value'] ?? null) : null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array<string, string> keyed by sales channel hex, plus 'global' for the
     *                               sales_channel_id = NULL default
     */
    private function readStyleConfig(Connection $connection): array
    {
        $configRows = $connection->fetchAllAssociative("
            SELECT
                LOWER(HEX(`sales_channel_id`)) AS sales_channel_hex,
                `configuration_value` AS configuration_value
            FROM `system_config`
            WHERE `configuration_key` = :key
        ", ['key' => self::SYSTEM_CONFIG_KEY]);

        $map = [];
        foreach ($configRows as $configRow) {
            $decoded = json_decode((string)($configRow['configuration_value'] ?? ''), true);
            $value = is_array($decoded) ? ($decoded['_value'] ?? null) : null;

            if (!is_string($value) || $value === '') {
                continue;
            }

            $key = $configRow['sales_channel_hex'] ?? 'global';
            $map[$key] = $value;
        }

        return $map;
    }

    /**
     * @param array<int, string> $salesChannelHexes
     * @param array<string, string> $styleBySalesChannel
     */
    private function resolveStyle(array $salesChannelHexes, array $styleBySalesChannel, ?string $globalValue): ?string
    {
        foreach ($salesChannelHexes as $salesChannelHex) {
            if (isset($styleBySalesChannel[$salesChannelHex])) {
                return $styleBySalesChannel[$salesChannelHex];
            }
        }

        return $globalValue;
    }
}