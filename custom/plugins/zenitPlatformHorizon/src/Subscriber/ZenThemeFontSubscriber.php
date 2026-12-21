<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Adapter\Cache\Event\AddCacheTagEvent;
use Shopware\Core\DevOps\Environment\EnvironmentHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Storefront\Event\StorefrontRenderEvent;
use Shopware\Storefront\Theme\Event\ThemeCompilerEnrichScssVariablesEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ResetInterface;
use zenit\PlatformHorizon\Service\Font\ZenFontFaceService;
use zenit\PlatformHorizon\Service\Font\ZenGoogleFontImporter;
use zenit\PlatformHorizon\Service\Font\ZenThemeFontService;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;

/**
 * Uses the fonts of the font management selected in the theme configuration: sets their font-family when the theme
 * is compiled and adds their @font-face rules and preloads to the storefront.
 */
class ZenThemeFontSubscriber implements EventSubscriberInterface, ResetInterface
{
    /**
     * Fonts whose import failed in this process, a compilation of all sales channels tries and reports each only once
     *
     * @var array<string, true>
     */
    private array $failedImports = [];

    public function __construct(
        private readonly ZenThemeFontService $themeFontService,
        private readonly ZenFontFaceService $fontFaceService,
        private readonly ZenGoogleFontImporter $googleFontImporter,
        private readonly ZenThemeEnvironmentHelperService $themeEnvironmentHelper,
        private readonly EntityRepository $notificationRepository,
        private readonly LoggerInterface $logger,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // before zenitPlatformFontChange, so the font-family of its font selection wins
            ThemeCompilerEnrichScssVariablesEvent::class => ['onScssVariables', 100],
            StorefrontRenderEvent::class => 'onStorefrontRender',
        ];
    }

    public function reset(): void
    {
        $this->failedImports = [];
    }

    public function onScssVariables(ThemeCompilerEnrichScssVariablesEvent $event): void
    {
        // a font of the font management is used like a custom font, the SCSS only knows the fonts of the theme
        foreach (ZenThemeFontService::ROLES as $role) {
            $selection = $event->getVariables()[ZenThemeFontService::getFontSelectField($role)] ?? null;

            if (\is_string($selection) && Uuid::isValid($selection)) {
                $event->addVariable(ZenThemeFontService::getFontSelectField($role), 'custom');
            }
        }

        $themeId = $event->getVariables()['theme-id'] ?? null;

        if (!\is_string($themeId) || !$this->hasDatabase()) {
            return;
        }

        $context = $event->getContext();
        $fields = $this->themeFontService->getThemeFields($themeId, $context);
        $value = static fn (string $field): mixed => $fields[$field]['value'] ?? null;
        $isLegacyImportDone = $this->themeFontService->isLegacyImportDone($themeId);
        $hasLegacyFont = false;

        foreach (ZenThemeFontService::ROLES as $role) {
            if ($this->themeFontService->isSelectedInFontChange($role, $event->getSalesChannelId())) {
                continue;
            }

            $hasLegacyFont = $hasLegacyFont || $this->themeFontService->getLegacyFont($role, $value) !== null;
            $folderId = $this->themeFontService->getFolderId($role, $value)
                ?? ($isLegacyImportDone ? null : $this->importLegacyFont($role, $value, $context));
            $folder = $folderId !== null ? $this->fontFaceService->loadFonts([$folderId], $context)->first() : null;

            if ($folder !== null && $folderId !== $value(ZenThemeFontService::getFontSelectField($role))) {
                $this->themeFontService->saveLegacySelection($themeId, $role, $folderId, $context);
            }

            if ($folder !== null) {
                $event->addVariable(ZenThemeFontService::getFontFamilyField($role), $this->fontFaceService->getFontFamily($folder));
            }
        }

        if ($hasLegacyFont) {
            $this->themeFontService->markLegacyImportDone($themeId);
        }
    }

    public function onStorefrontRender(StorefrontRenderEvent $event): void
    {
        if (\in_array($event->getRequest()->attributes->get('_route'), ['frontend.header', 'frontend.footer'], true)
            || !$this->themeEnvironmentHelper->isThemeAssigned()
        ) {
            return;
        }

        $salesChannelContext = $event->getSalesChannelContext();
        $value = fn (string $field): mixed => $this->themeEnvironmentHelper->getThemeConfigValue($field, $salesChannelContext);

        $fonts = $this->fontFaceService->loadFonts(
            array_map(
                fn (string $role): ?string => $this->themeFontService->isSelectedInFontChange($role, $salesChannelContext->getSalesChannelId())
                    ? null
                    : $this->themeFontService->getFolderId($role, $value),
                ZenThemeFontService::ROLES
            ),
            $event->getContext()
        );

        if ($fonts->count() === 0) {
            return;
        }

        // the event instead of CacheTagCollector::addTag(), which Shopware 6.7.0 does not have yet
        $this->eventDispatcher->dispatch(new AddCacheTagEvent(...array_map(
            static fn (string $folderId): string => ZenFontFaceService::getCacheTag($folderId),
            array_values($fonts->getIds())
        )));

        $event->setParameter('zenThemeFont', new ArrayStruct([
            // output unescaped inside a <style> element, a closing tag would allow injecting HTML
            'fontFaceCss' => str_ireplace('</style', '<\/style', $this->fontFaceService->buildFontFaceCss($fonts)),
            'preloadUrls' => $value(ZenThemeFontService::FIELD_PRELOAD) ? $this->fontFaceService->getPreloadUrls($fonts) : [],
        ]));
    }

    /**
     * Imports a Google font entered by name in a theme configuration of version 5.10 and earlier into the font
     * management, so it is delivered from the shop instead of Google
     *
     * @param callable(string): mixed $value
     */
    private function importLegacyFont(string $role, callable $value, Context $context): ?string
    {
        $legacyFont = $this->themeFontService->getLegacyFont($role, $value);

        if ($legacyFont === null || isset($this->failedImports[$legacyFont['name']])) {
            return null;
        }

        try {
            return $this->googleFontImporter->import($legacyFont['name'], $context, $legacyFont['fallback']);
        } catch (\Throwable $error) {
            $this->failedImports[$legacyFont['name']] = true;

            $this->logger->warning('zenit theme: Google font could not be imported into the font management', [
                'font' => $legacyFont['name'],
                'exception' => $error,
            ]);

            $context->scope(Context::SYSTEM_SCOPE, function (Context $context) use ($legacyFont, $error): void {
                $this->notificationRepository->create([[
                    'id' => Uuid::randomHex(),
                    'status' => 'warning',
                    'message' => \sprintf(
                        'Theme: The font "%s" could not be imported from Google Fonts into the font management. If you host it yourself, it is still loaded from your stylesheet, otherwise the fallback font is shown: import it in the theme menu under "Fonts" and select it in the theme configuration. (%s)',
                        $legacyFont['name'],
                        $error->getMessage()
                    ),
                    'adminOnly' => true,
                    'requiredPrivileges' => [],
                ]], $context);
            });

            return null;
        }
    }

    /**
     * Deployment servers compile the theme without a database
     */
    private function hasDatabase(): bool
    {
        $dsn = trim((string) EnvironmentHelper::getVariable('DATABASE_URL', getenv('DATABASE_URL')));

        return $dsn !== '' && $dsn !== 'mysql://_placeholder.test';
    }
}
