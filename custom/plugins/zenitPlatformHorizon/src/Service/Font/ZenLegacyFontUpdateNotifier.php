<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Called in postUpdate, which still runs with the container of the previous plugin version: the theme compilation
 * of the update runs without ZenThemeFontSubscriber, so a Google font of version 5.10 and earlier is only imported
 * into the font management on the next compilation. Asks the merchant to save the theme configuration once.
 */
class ZenLegacyFontUpdateNotifier
{
    private const THEME_NAME = 'zenitPlatformHorizon';

    private const MAX_THEME_DEPTH = 10;

    private const FIELD_IMPORT = 'zen-font-family-import';

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityRepository $notificationRepository,
    ) {
    }

    public function notify(Context $context): void
    {
        if (!$this->hasLegacyGoogleFont()) {
            return;
        }

        $context->scope(Context::SYSTEM_SCOPE, function (Context $context): void {
            $this->notificationRepository->create([[
                'id' => Uuid::randomHex(),
                'status' => 'warning',
                'message' => 'Theme: Fonts are now managed in the theme menu under "Fonts" and delivered from your shop. Save the theme configuration once, so your Google font is imported into the font management, until then the fallback font is shown.',
                'adminOnly' => true,
                'requiredPrivileges' => [],
            ]], $context);
        });
    }

    /**
     * True if this theme or one of its child themes uses "custom" with "zen-font-family-import" for a font role,
     * values that are not saved in a theme are inherited from its parent
     */
    private function hasLegacyGoogleFont(): bool
    {
        /** @var array<string, array{technical_name: ?string, parent_theme_id: ?string, config_values: ?string}> $themes */
        $themes = $this->connection->fetchAllAssociativeIndexed(
            'SELECT LOWER(HEX(`id`)) AS `id`, `technical_name`, LOWER(HEX(`parent_theme_id`)) AS `parent_theme_id`, `config_values`
            FROM `theme`'
        );

        foreach (array_keys($themes) as $themeId) {
            if (!$this->isOwnTheme((string) $themeId, $themes) || !$this->getValue((string) $themeId, self::FIELD_IMPORT, $themes)) {
                continue;
            }

            foreach (ZenThemeFontService::ROLES as $role) {
                if ($this->getValue((string) $themeId, ZenThemeFontService::getFontSelectField($role), $themes) === 'custom') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<string, array{technical_name: ?string, parent_theme_id: ?string, config_values: ?string}> $themes
     */
    private function getValue(string $themeId, string $field, array $themes): mixed
    {
        for ($depth = 0; $depth < self::MAX_THEME_DEPTH && isset($themes[$themeId]); ++$depth) {
            $configValues = json_decode((string) $themes[$themeId]['config_values'], true);

            if (\is_array($configValues) && \array_key_exists($field, $configValues)) {
                return $configValues[$field]['value'] ?? null;
            }

            $themeId = (string) $themes[$themeId]['parent_theme_id'];
        }

        return null;
    }

    /**
     * @param array<string, array{technical_name: ?string, parent_theme_id: ?string, config_values: ?string}> $themes
     */
    private function isOwnTheme(string $themeId, array $themes): bool
    {
        for ($depth = 0; $depth < self::MAX_THEME_DEPTH && isset($themes[$themeId]); ++$depth) {
            if ($themes[$themeId]['technical_name'] === self::THEME_NAME) {
                return true;
            }

            $themeId = (string) $themes[$themeId]['parent_theme_id'];
        }

        return false;
    }
}
