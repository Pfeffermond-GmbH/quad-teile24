<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Product\SalesChannel\Listing;

use Shopware\Core\Content\Product\SalesChannel\Listing\AbstractProductListingRoute;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingRouteResponse;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use zenit\PlatformHorizon\Service\ProductVariantsLoaderService;

class ProductListingRouteDecorator extends AbstractProductListingRoute
{
    public function __construct(
        private readonly AbstractProductListingRoute $inner,
        private readonly ProductVariantsLoaderService $productVariantsLoaderService,
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService
    ) {}

    public function getDecorated(): AbstractProductListingRoute
    {
        return $this->inner;
    }

    public function load(string $categoryId, Request $request, SalesChannelContext $context, Criteria $criteria): ProductListingRouteResponse
    {
        $response = $this->inner->load($categoryId, $request, $context, $criteria);

        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return $response;
        }

        if ($this->hasCardVariantSwitch($context)) {
            $this->productVariantsLoaderService->loadVariantsBulk($response->getResult()->getEntities()->getElements(), $context);
        }

        return $response;
    }

    private function hasCardVariantSwitch(SalesChannelContext $salesChannelContext): ?bool
    {
        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($salesChannelContext);

        $cardVariantSwitchValue = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-position', $salesChannelContext, $themeId);
        $cardVariantSwitchValueMobile = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-position-mobile', $salesChannelContext, $themeId);

        return !in_array($cardVariantSwitchValue, [null, 'none', 'hidden'], true) || !in_array($cardVariantSwitchValueMobile, [null, 'none', 'hidden'], true);
    }
}
