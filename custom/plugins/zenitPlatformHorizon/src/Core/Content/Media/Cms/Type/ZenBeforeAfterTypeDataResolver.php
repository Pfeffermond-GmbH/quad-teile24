<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenBeforeAfterStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\Cms\AbstractDefaultMediaResolver;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

class ZenBeforeAfterTypeDataResolver extends AbstractCmsElementResolver
{
    private const MEDIA_FIELDS = ['mediaBefore', 'mediaAfter'];

    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        private readonly AbstractDefaultMediaResolver $mediaResolver
    ) {
    }

    public function getType(): string
    {
        return 'zen-before-after';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return null;
        }

        $mediaIds = [];

        foreach (self::MEDIA_FIELDS as $field) {
            $mediaConfig = $slot->getFieldConfig()->get($field);

            if ($mediaConfig === null || !$mediaConfig->isStatic() || !$mediaConfig->getValue()) {
                continue;
            }

            $mediaIds[] = $mediaConfig->getStringValue();
        }

        if (empty($mediaIds)) {
            return null;
        }

        $criteriaCollection = new CriteriaCollection();
        $criteriaCollection->add('media_' . $slot->getUniqueIdentifier(), MediaDefinition::class, new Criteria(array_unique($mediaIds)));

        return $criteriaCollection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $beforeAfter = new ZenBeforeAfterStruct();
        $slot->setData($beforeAfter);

        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return;
        }

        $mediaBefore = $this->resolveMedia($slot, $result, 'mediaBefore');
        if ($mediaBefore !== null) {
            $beforeAfter->setMediaBeforeId($this->resolveMediaId($slot, 'mediaBefore'));
            $beforeAfter->setMediaBefore($mediaBefore);
        }

        $mediaAfter = $this->resolveMedia($slot, $result, 'mediaAfter');
        if ($mediaAfter !== null) {
            $beforeAfter->setMediaAfterId($this->resolveMediaId($slot, 'mediaAfter'));
            $beforeAfter->setMediaAfter($mediaAfter);
        }
    }

    private function resolveMediaId(CmsSlotEntity $slot, string $field): ?string
    {
        $mediaConfig = $slot->getFieldConfig()->get($field);

        if ($mediaConfig === null || !$mediaConfig->isStatic()) {
            return null;
        }

        return $mediaConfig->getStringValue();
    }

    private function resolveMedia(CmsSlotEntity $slot, ElementDataCollection $result, string $field): ?MediaEntity
    {
        $mediaConfig = $slot->getFieldConfig()->get($field);

        if ($mediaConfig === null || !$mediaConfig->getValue()) {
            return null;
        }

        if ($mediaConfig->isDefault()) {
            return $this->mediaResolver->getDefaultCmsMediaEntity($mediaConfig->getStringValue());
        }

        if (!$mediaConfig->isStatic()) {
            return null;
        }

        $searchResult = $result->get('media_' . $slot->getUniqueIdentifier());
        if (!$searchResult) {
            return null;
        }

        $media = $searchResult->get($mediaConfig->getStringValue());

        return $media instanceof MediaEntity ? $media : null;
    }
}
