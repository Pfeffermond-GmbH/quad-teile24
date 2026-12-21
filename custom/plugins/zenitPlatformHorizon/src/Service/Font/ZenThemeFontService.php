<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Plugin\KernelPluginCollection;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Theme\ConfigLoader\AbstractConfigLoader;
use Shopware\Storefront\Theme\Event\ThemeConfigChangedEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Resolves the fonts of the font management selected in the theme configuration.
 *
 * The font select of a role (base/headline) holds either a font of the theme or the id of a font folder.
 * Theme configurations of version 5.10 and earlier selected "custom", entered a Google font by name and loaded it
 * from Google ("zen-font-family-import"), such a font is used from the font management by its name.
 *
 * A font selected in the plugin zenitPlatformFontChange takes precedence over the theme configuration.
 */
class ZenThemeFontService
{
    final public const ROLES = ['base', 'headline'];

    final public const FIELD_PRELOAD = 'zen-font-preload';

    private const FIELD_LEGACY_IMPORT = 'zen-font-family-import';

    // only themes that are this zenit theme or inherit from it, every zenit theme runs the same code
    private const THEME_NAME = 'zenitPlatformHorizon';

    private const MAX_THEME_DEPTH = 10;

    private const FONT_CHANGE_PLUGIN = 'zenit\\PlatformFontChange\\zenitPlatformFontChange';

    private const FONT_CHANGE_CONFIG_PATH = 'zenitPlatformFontChange.settings.font';

    // outside of ".config." so it is no setting of the plugin configuration
    final public const LEGACY_IMPORT_THEME_IDS_CONFIG_PATH ='zenitPlatformHorizon.legacyFontImportThemeIds';

    public function __construct(
        private readonly ZenFontFolderService $folderService,
        private readonly AbstractConfigLoader $configLoader,
        private readonly Connection $connection,
        private readonly SystemConfigService $systemConfig,
        private readonly KernelPluginCollection $kernelPlugins,
        private readonly EntityRepository $themeRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * True if the plugin zenitPlatformFontChange is active and a font is selected there for the role
     */
    public function isSelectedInFontChange(string $role, ?string $salesChannelId): bool
    {
        if (!$this->kernelPlugins->get(self::FONT_CHANGE_PLUGIN)?->isActive()) {
            return false;
        }

        $folderId = $this->systemConfig->get(self::FONT_CHANGE_CONFIG_PATH . ucfirst($role), $salesChannelId);

        return \is_string($folderId) && Uuid::isValid($folderId);
    }

    /**
     * Theme config field of the font select, holds a font of the theme, "custom" or the id of a font folder
     */
    public static function getFontSelectField(string $role): string
    {
        return 'zen-font-family-' . $role . '-default';
    }

    /**
     * Theme config field the SCSS uses as font-family, overwritten with the selected font when compiling
     */
    public static function getFontFamilyField(string $role): string
    {
        return 'sw-font-family-' . $role;
    }

    /**
     * Returns the id of the font folder used for the role, or null if the role uses a font of the theme
     *
     * @param callable(string): mixed $value returns the value of a theme config field
     */
    public function getFolderId(string $role, callable $value): ?string
    {
        $selection = $value(self::getFontSelectField($role));

        if (\is_string($selection) && Uuid::isValid($selection)) {
            return $selection;
        }

        $legacyFont = $this->getLegacyFont($role, $value);

        return $legacyFont !== null ? $this->folderService->findFontFolderId($legacyFont['name']) : null;
    }

    /**
     * Google font entered by name in a theme configuration of version 5.10 and earlier with "custom" selected,
     * e.g. "'Roboto Condensed', serif" => ['name' => 'Roboto Condensed', 'fallback' => 'serif']
     *
     * @param callable(string): mixed $value
     *
     * @return array{name: string, fallback: ?string}|null
     */
    public function getLegacyFont(string $role, callable $value): ?array
    {
        $selection = $value(self::getFontSelectField($role));

        if (($selection !== null && $selection !== 'custom') || !$value(self::FIELD_LEGACY_IMPORT)) {
            return null;
        }

        $fontFamily = $value(self::getFontFamilyField($role));

        if (!\is_string($fontFamily)) {
            return null;
        }

        $parts = array_map(static fn (string $part): string => trim($part, " \t\n\r'\""), explode(',', $fontFamily));

        // Google font names only consist of letters, digits and spaces
        if (!preg_match('/^[\p{L}\p{N} ]{1,100}$/u', $parts[0])) {
            return null;
        }

        $fallback = $parts[\count($parts) - 1];

        return [
            'name' => $parts[0],
            'fallback' => \in_array($fallback, ZenFontFaceService::FALLBACKS, true) ? $fallback : null,
        ];
    }

    /**
     * Theme config fields of the theme with their values, empty if the theme is no theme of this zenit theme
     *
     * @return array<string, array<string, mixed>>
     */
    public function getThemeFields(string $themeId, Context $context): array
    {
        if (!$this->isOwnTheme($themeId)) {
            return [];
        }

        return $this->configLoader->load($themeId, $context)->getThemeConfig()['fields'] ?? [];
    }

    /**
     * True if the Google fonts of version 5.10 and earlier of the theme were already handed to the font management.
     * Stored per theme instead of in the theme config, a theme config value would be inherited by the child themes.
     */
    public function isLegacyImportDone(string $themeId): bool
    {
        return \in_array($themeId, $this->getLegacyImportThemeIds(), true);
    }

    /**
     * Marks the theme, so a font that could not be imported, e.g. a font the merchant hosts in the shop, is not
     * requested from Google again on every compilation
     */
    public function markLegacyImportDone(string $themeId): void
    {
        if ($this->isLegacyImportDone($themeId)) {
            return;
        }

        $this->systemConfig->set(
            self::LEGACY_IMPORT_THEME_IDS_CONFIG_PATH,
            [...$this->getLegacyImportThemeIds(), $themeId]
        );
    }

    /**
     * Replaces "custom" with the font folder in the theme that stores it, the theme itself or one of its parents,
     * so a Google font of version 5.10 and earlier is selected like any other font of the font management
     */
    public function saveLegacySelection(string $themeId, string $role, string $folderId, Context $context): void
    {
        $field = self::getFontSelectField($role);
        $compiledThemeId = $themeId;

        for ($depth = 0; $depth < self::MAX_THEME_DEPTH && Uuid::isValid($themeId); ++$depth) {
            $theme = $this->connection->fetchAssociative(
                'SELECT `config_values`, LOWER(HEX(`parent_theme_id`)) AS `parent_theme_id` FROM `theme` WHERE `id` = :id',
                ['id' => Uuid::fromHexToBytes($themeId)]
            );

            if ($theme === false) {
                return;
            }

            $configValues = json_decode((string) $theme['config_values'], true);
            $configValues = \is_array($configValues) ? $configValues : [];

            if (\array_key_exists($field, $configValues)) {
                if (($configValues[$field]['value'] ?? null) === 'custom') {
                    $configValues[$field]['value'] = $folderId;
                    $this->themeRepository->update([['id' => $themeId, 'configValues' => $configValues]], $context);

                    // invalidates the cached theme config, of the inheriting theme as well
                    foreach (array_unique([$themeId, $compiledThemeId]) as $changedThemeId) {
                        $this->eventDispatcher->dispatch(new ThemeConfigChangedEvent($changedThemeId, [$field => $folderId], $context));
                    }
                }

                return;
            }

            if (!\is_string($theme['parent_theme_id'])) {
                return;
            }

            $themeId = $theme['parent_theme_id'];
        }
    }

    /**
     * @return list<string>
     */
    private function getLegacyImportThemeIds(): array
    {
        $themeIds = $this->systemConfig->get(self::LEGACY_IMPORT_THEME_IDS_CONFIG_PATH);

        return \is_array($themeIds) ? array_values(array_filter($themeIds, 'is_string')) : [];
    }

    /**
     * True if the theme is this zenit theme or inherits from it
     */
    private function isOwnTheme(string $themeId): bool
    {
        for ($depth = 0; $depth < self::MAX_THEME_DEPTH && Uuid::isValid($themeId); ++$depth) {
            $theme = $this->connection->fetchAssociative(
                'SELECT `technical_name`, LOWER(HEX(`parent_theme_id`)) AS `parent_theme_id` FROM `theme` WHERE `id` = :id',
                ['id' => Uuid::fromHexToBytes($themeId)]
            );

            if ($theme === false) {
                return false;
            }

            if ($theme['technical_name'] === self::THEME_NAME) {
                return true;
            }

            if (!\is_string($theme['parent_theme_id'])) {
                return false;
            }

            $themeId = $theme['parent_theme_id'];
        }

        return false;
    }
}
