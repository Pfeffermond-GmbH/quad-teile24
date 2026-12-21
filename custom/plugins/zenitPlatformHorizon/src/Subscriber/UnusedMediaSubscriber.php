<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Media\Event\UnusedMediaSearchEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

// we need this subscriber to prevent 'media:delete-unused' (UnusedMediaPurger) from deleting media used by zen-elements
class UnusedMediaSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Connection $connection
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            UnusedMediaSearchEvent::class => 'removeUsedMedia',
        ];
    }

    public function removeUsedMedia(UnusedMediaSearchEvent $event): void
    {
        $event->markAsUsed($this->findMediaIdsInZenImages($event));
        $event->markAsUsed($this->findMediaIdsInZenImageSlider($event));

        // we do not have to go through slot_config overrides ('category_translation' 'product_translation') because this is handled for all slots by default
    }

    /**
     * @return array<string>
     */
    private function findMediaIdsInZenImages(UnusedMediaSearchEvent $event): array
    {
        $sql = <<<'SQL'
        SELECT JSON_ARRAY(JSON_EXTRACT(config, "$.media.value")) as mediaId
        FROM cms_slot_translation
        INNER JOIN cms_slot ON (cms_slot_translation.cms_slot_id = cms_slot.id)
        WHERE (cms_slot.type = 'zen-teaser' OR cms_slot.type = 'zen-text-banner' OR cms_slot.type = 'zen-search-banner')
        AND JSON_OVERLAPS(
            JSON_EXTRACT(config, "$.media.value"),
            JSON_ARRAY(:ids)
        );
        SQL;

        return $this->executeQueryWithIds($sql, $event);
    }

    /**
     * @return array<string>
     */
    private function findMediaIdsInZenImageSlider(UnusedMediaSearchEvent $event): array
    {
        $sql = <<<'SQL'
        SELECT JSON_EXTRACT(config, "$.sliderItems.value[*].mediaId") as mediaId
        FROM cms_slot_translation
        INNER JOIN cms_slot ON (cms_slot_translation.cms_slot_id = cms_slot.id)
        WHERE (cms_slot.type = 'zen-image-slider')
        AND JSON_OVERLAPS(
            JSON_EXTRACT(config, "$.sliderItems.value[*].mediaId"),
            JSON_ARRAY(:ids)
        );
        SQL;

        return $this->executeQueryWithIds($sql, $event);
    }

    /**
     * @return array<string>
     */
    private function executeQueryWithIds(string $sql, UnusedMediaSearchEvent $event): array
    {
        $result = $this->connection->fetchFirstColumn(
            $sql,
            ['ids' => $event->getUnusedIds()],
            ['ids' => ArrayParameterType::STRING]
        );

        // json_decode each row and flatten the result to an array of ids
        return array_merge(
            ...array_map(fn (string $ids) => json_decode($ids, true, \JSON_THROW_ON_ERROR), $result)
        );
    }
}
