<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenHotspotImageStruct;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenHotspotStruct;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenShopTheLookStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use zenit\PlatformHorizon\Service\ZenProductCardEnrichmentService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\Cms\AbstractDefaultMediaResolver;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Image with product hotspots and a product slider with the products of the hotspots.
 * The products are enriched like the ones of the product slider (ZenProductCardEnrichmentService),
 * so the product cards look and behave the same.
 */
class ZenShopTheLookTypeDataResolver extends AbstractZenHotspotTypeDataResolver
{
    public function __construct(
        ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        AbstractDefaultMediaResolver $mediaResolver,
        SystemConfigService $systemConfigService,
        private readonly ZenProductCardEnrichmentService $zenProductCardEnrichmentService
    ) {
        parent::__construct($zenThemeEnvironmentHelperService, $mediaResolver, $systemConfigService);
    }

    public function getType(): string
    {
        return 'zen-shop-the-look';
    }

    protected function createStruct(): ZenHotspotImageStruct
    {
        return new ZenShopTheLookStruct();
    }

    /**
     * @return string[]
     */
    protected function getAllowedTypes(): array
    {
        return [ZenHotspotStruct::TYPE_PRODUCT];
    }

    /**
     * @param string[] $productIds
     */
    protected function createProductCriteria(array $productIds, ResolverContext $resolverContext): Criteria
    {
        $criteria = parent::createProductCriteria($productIds, $resolverContext);

        $this->zenProductCardEnrichmentService->addAssociations($criteria, $resolverContext->getSalesChannelContext());

        return $criteria;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        parent::enrich($slot, $resolverContext, $result);

        $struct = $slot->getData();

        if (!$struct instanceof ZenShopTheLookStruct || !$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return;
        }

        // one card per product, even if several hotspots show the same product
        $products = new ProductCollection();
        foreach ($struct->getHotspots() as $hotspot) {
            $product = $hotspot->getProduct();

            if ($product !== null && !$products->has($product->getId())) {
                $products->add($product);
            }
        }

        $struct->setProducts($products);

        $this->zenProductCardEnrichmentService->enrichProducts($products, $resolverContext->getSalesChannelContext());
    }
}
