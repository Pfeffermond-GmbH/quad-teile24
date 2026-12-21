<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeletedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\PlatformRequest;
use Shopware\Storefront\Theme\ThemeService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use zenit\PlatformHorizon\Service\Font\ZenThemeFontService;

/**
 * Compiles the theme of every sales channel whose selected font was renamed, got another fallback or was deleted,
 * as this changes the font-family of the theme
 */
class ZenFontThemeCompileSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ZenThemeFontService $themeFontService,
        private readonly ThemeService $themeService,
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'media_folder.written' => 'onFontFolderWritten',
            'media_folder.deleted' => 'onFontFolderDeleted',
        ];
    }

    public function onFontFolderWritten(EntityWrittenEvent $event): void
    {
        $folderIds = [];

        foreach ($event->getWriteResults() as $result) {
            $payload = $result->getPayload();

            if (\is_string($result->getPrimaryKey()) && (\array_key_exists('name', $payload) || \array_key_exists('customFields', $payload))) {
                $folderIds[] = $result->getPrimaryKey();
            }
        }

        $this->compileSalesChannelsUsing($folderIds);
    }

    public function onFontFolderDeleted(EntityDeletedEvent $event): void
    {
        $this->compileSalesChannelsUsing(array_values(array_filter($event->getIds(), 'is_string')));
    }

    /**
     * @param list<string> $folderIds
     */
    private function compileSalesChannelsUsing(array $folderIds): void
    {
        if ($folderIds === []) {
            return;
        }

        $context = $this->getContext();
        $firstError = null;

        /** @var array<string, string> $themeIdsBySalesChannel */
        $themeIdsBySalesChannel = $this->connection->fetchAllKeyValue(
            'SELECT LOWER(HEX(`sales_channel_id`)), LOWER(HEX(`theme_id`)) FROM `theme_sales_channel`'
        );

        foreach ($themeIdsBySalesChannel as $salesChannelId => $themeId) {
            if (!$this->usesFont($themeId, $folderIds, $context)) {
                continue;
            }

            try {
                $this->themeService->compileTheme($salesChannelId, $themeId, $context);
            } catch (\Throwable $error) {
                $this->logger->error('zenit theme: theme compilation failed after a font change', [
                    'salesChannelId' => $salesChannelId,
                    'themeId' => $themeId,
                    'exception' => $error,
                ]);

                $firstError ??= $error;
            }
        }

        if ($firstError !== null) {
            throw $firstError;
        }
    }

    /**
     * @param list<string> $folderIds
     */
    private function usesFont(string $themeId, array $folderIds, Context $context): bool
    {
        $fields = $this->themeFontService->getThemeFields($themeId, $context);
        $value = static fn (string $field): mixed => $fields[$field]['value'] ?? null;

        foreach (ZenThemeFontService::ROLES as $role) {
            if (\in_array($this->themeFontService->getFolderId($role, $value), $folderIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The admin user's context, so an asynchronous compilation notifies the administration
     */
    private function getContext(): Context
    {
        $context = $this->requestStack->getMainRequest()?->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

        return $context instanceof Context ? $context : Context::createDefaultContext();
    }
}
