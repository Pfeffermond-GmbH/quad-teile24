<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenHotspotImageStruct;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenHotspotStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\Cms\AbstractDefaultMediaResolver;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Shared resolver for elements with an image and hotspots on it (zen-hotspot-image, shop the look).
 * It loads the image and the products of all product hotspots in one request and removes hotspots,
 * that can not be shown, e.g. because their product is inactive, not visible or deleted.
 *
 * Elements built on top of it can load additional products via getAdditionalProductIds() and read
 * them in enrich() with getProduct().
 */
abstract class AbstractZenHotspotTypeDataResolver extends AbstractCmsElementResolver
{
    protected const MEDIA_FIELD = 'media';
    protected const HOTSPOTS_FIELD = 'hotspots';

    public function __construct(
        protected readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        protected readonly AbstractDefaultMediaResolver $mediaResolver,
        protected readonly SystemConfigService $systemConfigService
    ) {
    }

    abstract protected function createStruct(): ZenHotspotImageStruct;

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return null;
        }

        $criteriaCollection = new CriteriaCollection();

        $mediaConfig = $slot->getFieldConfig()->get(static::MEDIA_FIELD);
        if ($mediaConfig !== null && $mediaConfig->isStatic() && $mediaConfig->getValue()) {
            $criteriaCollection->add(
                'media_' . $slot->getUniqueIdentifier(),
                MediaDefinition::class,
                new Criteria([$mediaConfig->getStringValue()])
            );
        }

        $productIds = array_values(array_unique(array_merge(
            $this->getHotspotProductIds($slot),
            $this->getAdditionalProductIds($slot)
        )));

        if (!empty($productIds)) {
            $criteriaCollection->add(
                'products_' . $slot->getUniqueIdentifier(),
                ProductDefinition::class,
                $this->createProductCriteria($productIds, $resolverContext)
            );
        }

        return $criteriaCollection->all() ? $criteriaCollection : null;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $struct = $this->createStruct();
        $slot->setData($struct);

        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return;
        }

        $media = $this->resolveMedia($slot, $result);
        if ($media !== null) {
            $struct->setMedia($media);

            $mediaConfig = $slot->getFieldConfig()->get(static::MEDIA_FIELD);
            if ($mediaConfig !== null && $mediaConfig->isStatic()) {
                $struct->setMediaId($mediaConfig->getStringValue());
            }
        }

        $struct->setHotspots($this->resolveHotspots($slot, $result, $resolverContext->getSalesChannelContext()));
    }

    /**
     * @return string[]
     */
    protected function getAdditionalProductIds(CmsSlotEntity $slot): array
    {
        return [];
    }

    /**
     * @param string[] $productIds
     */
    protected function createProductCriteria(array $productIds, ResolverContext $resolverContext): Criteria
    {
        $criteria = new Criteria($productIds);
        // ... needed for the variation of variants, e.g. "Size: L"
        $criteria->addAssociation('options.group');

        return $criteria;
    }

    /**
     * @return string[]
     */
    protected function getAllowedTypes(): array
    {
        return [ZenHotspotStruct::TYPE_PRODUCT, ZenHotspotStruct::TYPE_LINK, ZenHotspotStruct::TYPE_TEXT];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getRawHotspots(CmsSlotEntity $slot): array
    {
        $config = $slot->getFieldConfig()->get(static::HOTSPOTS_FIELD);
        $hotspots = $config?->getValue();

        if (!\is_array($hotspots)) {
            return [];
        }

        return array_values(array_filter($hotspots, static fn ($hotspot) => \is_array($hotspot)));
    }

    /**
     * @return string[]
     */
    protected function getHotspotProductIds(CmsSlotEntity $slot): array
    {
        $productIds = [];

        foreach ($this->getRawHotspots($slot) as $hotspot) {
            $productId = $hotspot['productId'] ?? null;

            if (($hotspot['type'] ?? null) === ZenHotspotStruct::TYPE_PRODUCT && \is_string($productId) && Uuid::isValid($productId)) {
                $productIds[] = $productId;
            }
        }

        return $productIds;
    }

    /**
     * @return ZenHotspotStruct[]
     */
    protected function resolveHotspots(CmsSlotEntity $slot, ElementDataCollection $result, SalesChannelContext $context): array
    {
        $hotspots = [];

        foreach ($this->getRawHotspots($slot) as $index => $rawHotspot) {
            $hotspot = $this->createHotspot($slot, $result, $context, $rawHotspot, $index);

            if ($hotspot !== null) {
                $hotspots[] = $hotspot;
            }
        }

        return $hotspots;
    }

    /**
     * @param array<string, mixed> $rawHotspot
     */
    protected function createHotspot(
        CmsSlotEntity $slot,
        ElementDataCollection $result,
        SalesChannelContext $context,
        array $rawHotspot,
        int $index
    ): ?ZenHotspotStruct {
        $type = $rawHotspot['type'] ?? null;

        if (!\in_array($type, $this->getAllowedTypes(), true)) {
            return null;
        }

        $hotspot = new ZenHotspotStruct();
        $hotspot->setId(\is_string($rawHotspot['id'] ?? null) && $rawHotspot['id'] !== '' ? $rawHotspot['id'] : (string) $index);
        $hotspot->setType($type);
        $hotspot->setTop($this->clampPosition($rawHotspot['top'] ?? 50));
        $hotspot->setLeft($this->clampPosition($rawHotspot['left'] ?? 50));

        if ($type === ZenHotspotStruct::TYPE_PRODUCT) {
            $productId = $rawHotspot['productId'] ?? null;
            $product = \is_string($productId) ? $this->getProduct($slot, $result, $context, $productId) : null;

            if ($product === null) {
                return null;
            }

            $hotspot->setProductId($product->getId());
            $hotspot->setProduct($product);

            return $hotspot;
        }

        $title = trim((string) ($rawHotspot['title'] ?? ''));
        $content = trim((string) ($rawHotspot['content'] ?? ''));
        $url = $type === ZenHotspotStruct::TYPE_LINK ? trim((string) ($rawHotspot['url'] ?? '')) : '';

        // a hotspot without any content would open an empty popover
        if ($title === '' && trim(strip_tags($content)) === '' && $url === '') {
            return null;
        }

        $hotspot->setTitle($title !== '' ? $title : null);
        $hotspot->setContent(trim(strip_tags($content)) !== '' ? $content : null);
        $hotspot->setUrl($url !== '' ? $url : null);
        $hotspot->setNewTab($url !== '' && !empty($rawHotspot['newTab']));

        return $hotspot;
    }

    protected function getProduct(
        CmsSlotEntity $slot,
        ElementDataCollection $result,
        SalesChannelContext $context,
        string $productId
    ): ?SalesChannelProductEntity {
        $product = $result->get('products_' . $slot->getUniqueIdentifier())?->get($productId);

        if (!$product instanceof SalesChannelProductEntity) {
            return null;
        }

        // same behaviour as the product box of the core
        if ($product->getIsCloseout()
            && $product->getStock() <= 0
            && $this->systemConfigService->getBool('core.listing.hideCloseoutProductsWhenOutOfStock', $context->getSalesChannelId())
        ) {
            return null;
        }

        return $product;
    }

    protected function resolveMedia(CmsSlotEntity $slot, ElementDataCollection $result): ?MediaEntity
    {
        $mediaConfig = $slot->getFieldConfig()->get(static::MEDIA_FIELD);

        if ($mediaConfig === null || !$mediaConfig->getValue()) {
            return null;
        }

        if ($mediaConfig->isDefault()) {
            return $this->mediaResolver->getDefaultCmsMediaEntity($mediaConfig->getStringValue());
        }

        if (!$mediaConfig->isStatic()) {
            return null;
        }

        $media = $result->get('media_' . $slot->getUniqueIdentifier())?->get($mediaConfig->getStringValue());

        return $media instanceof MediaEntity ? $media : null;
    }

    private function clampPosition(mixed $value): float
    {
        if (!is_numeric($value)) {
            return 50.0;
        }

        return round(min(100, max(0, (float) $value)), 2);
    }
}
