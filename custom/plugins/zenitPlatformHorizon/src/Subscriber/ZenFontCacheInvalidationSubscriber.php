<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Adapter\Cache\CacheInvalidator;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeleteEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use zenit\PlatformHorizon\Service\Font\ZenFontFaceService;
use zenit\PlatformHorizon\Service\Font\ZenFontFolderService;

/**
 * Invalidates the cached storefront pages that contain the @font-face rules of a font
 * when its files are uploaded, renamed or deleted, or the font itself is changed or deleted
 */
class ZenFontCacheInvalidationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly CacheInvalidator $cacheInvalidator,
        private readonly Connection $connection,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'media.written' => 'onMediaWritten',
            'media_folder.written' => 'onFontFolderWritten',
            EntityDeleteEvent::class => 'onBeforeDelete',
        ];
    }

    public function onMediaWritten(EntityWrittenEvent $event): void
    {
        $this->invalidate($this->getFontFolderIds($event->getIds()));
    }

    public function onFontFolderWritten(EntityWrittenEvent $event): void
    {
        $this->invalidate($event->getIds());
    }

    public function onBeforeDelete(EntityDeleteEvent $event): void
    {
        $folderIds = [
            ...$this->getFontFolderIds($event->getIds('media')),
            ...$event->getIds('media_folder'),
        ];

        if ($folderIds !== []) {
            $event->addSuccess(fn () => $this->invalidate($folderIds));
        }
    }

    /**
     * Font folders of the given media, media outside of the media folder "Fonts" are ignored
     *
     * @param array<mixed> $mediaIds
     *
     * @return list<string>
     */
    private function getFontFolderIds(array $mediaIds): array
    {
        $mediaIds = array_values(array_filter($mediaIds, static fn ($id): bool => \is_string($id) && Uuid::isValid($id)));

        if ($mediaIds === []) {
            return [];
        }

        return $this->connection->fetchFirstColumn(
            'SELECT DISTINCT LOWER(HEX(`folder`.`id`))
            FROM `media`
            INNER JOIN `media_folder` `folder` ON `folder`.`id` = `media`.`media_folder_id`
            INNER JOIN `media_folder` `root` ON `root`.`id` = `folder`.`parent_id`
            INNER JOIN `media_default_folder` `default` ON `default`.`id` = `root`.`default_folder_id`
            WHERE `default`.`entity` = :entity AND `media`.`id` IN (:ids)',
            ['entity' => ZenFontFolderService::DEFAULT_FOLDER_ENTITY, 'ids' => Uuid::fromHexToBytesList($mediaIds)],
            ['ids' => ArrayParameterType::BINARY]
        );
    }

    /**
     * @param array<mixed> $folderIds
     */
    private function invalidate(array $folderIds): void
    {
        $this->cacheInvalidator->invalidate(array_map(
            static fn (string $folderId): string => ZenFontFaceService::getCacheTag($folderId),
            array_values(array_filter($folderIds, 'is_string'))
        ));
    }
}
