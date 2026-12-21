<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Product\Cms;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use zenit\PlatformHorizon\Service\ZenProductCardEnrichmentService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\CmsElementResolverInterface;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;

class ProductSliderCmsElementResolverDecorator extends AbstractCmsElementResolver
{
    /** @var CmsElementResolverInterface $elementResolver */
    private CmsElementResolverInterface $elementResolver;

    public function getType(): string
    {
        return $this->elementResolver->getType();
    }

    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        CmsElementResolverInterface $elementResolver,
        private readonly ZenProductCardEnrichmentService $zenProductCardEnrichmentService
    )
    {
        $this->elementResolver = $elementResolver;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $criteriaCollection = $this->elementResolver->collect($slot, $resolverContext);

        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return $criteriaCollection;
        }

        if ($criteriaCollection) {
            foreach ($criteriaCollection as $productCriteria) {
                foreach ($productCriteria as $criteria) {
                    $this->zenProductCardEnrichmentService->addAssociations($criteria, $resolverContext->getSalesChannelContext());
                }
            }
        }

        return $criteriaCollection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $this->elementResolver->enrich($slot, $resolverContext, $result);

        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return;
        }

        $products = $slot->getData()?->getProducts();

        if ($products !== null) {
            $this->zenProductCardEnrichmentService->enrichProducts($products, $resolverContext->getSalesChannelContext());
        }
    }
}
