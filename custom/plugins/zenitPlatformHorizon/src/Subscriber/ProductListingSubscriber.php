<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use zenit\PlatformHorizon\Service\ProductVariantsLoaderService;
use zenit\PlatformHorizon\Service\ZenProductCardEnrichmentService;
use zenit\PlatformHorizon\Service\ZenReviewCountService;
use Shopware\Core\Content\Product\Events\ProductCrossSellingsLoadedEvent;
use Shopware\Core\Content\Product\Events\ProductCrossSellingStreamCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductCrossSellingIdsCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductListingResultEvent;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSearchCriteriaEvent;
use Shopware\Storefront\Page\Wishlist\WishlistPageLoadedEvent;
use Shopware\Storefront\Pagelet\Wishlist\GuestWishlistPageletLoadedEvent;
use Shopware\Storefront\Page\Wishlist\WishListPageProductCriteriaEvent;
use Shopware\Storefront\Pagelet\Wishlist\GuestWishListPageletProductCriteriaEvent;

class ProductListingSubscriber implements EventSubscriberInterface
{
    /**
     * @var SalesChannelContext
     */
    private $salesChannelContext;

    /**
     * @var string
     */
    private $themeId;

    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        private readonly ProductVariantsLoaderService $productVariantsLoaderService,
        private readonly ZenReviewCountService $zenReviewCountService,
        private readonly SystemConfigService $systemConfigService,
        private readonly ZenProductCardEnrichmentService $zenProductCardEnrichmentService
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ProductCrossSellingIdsCriteriaEvent::class => 'handleCrossSellingRequest',
            ProductCrossSellingStreamCriteriaEvent::class => 'handleCrossSellingStreamLoadRequest',
            ProductCrossSellingsLoadedEvent::class => 'handleCrossSellingLoadedRequest',
            ProductListingCriteriaEvent::class => 'handleListingRequest',
            ProductSearchCriteriaEvent::class => 'handleSearchRequest',
            ProductListingResultEvent::class => 'onListingResult',
            WishlistPageLoadedEvent::class => 'onWishlistPageLoaded',
            GuestWishlistPageletLoadedEvent::class => 'onGuestWishlistPageletLoaded',
            WishListPageProductCriteriaEvent::class => 'handleWishlistRequest',
            GuestWishListPageletProductCriteriaEvent::class => 'handleWishlistRequest',
        ];
    }

    public function handleCrossSellingRequest(ProductCrossSellingIdsCriteriaEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        $this->zenProductCardEnrichmentService->addAssociations($event->getCriteria(), $event->getSalesChannelContext());
    }

    public function handleCrossSellingStreamLoadRequest(ProductCrossSellingStreamCriteriaEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        $this->zenProductCardEnrichmentService->addAssociations($event->getCriteria(), $event->getSalesChannelContext());
    }

    public function handleCrossSellingLoadedRequest(ProductCrossSellingsLoadedEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        if ($this->hasCardVariantSwitch()) {
            $productStreams = $event->getCrossSellings()->getElements();

            foreach ($productStreams as $streams) {
                $this->productVariantsLoaderService->loadVariantsBulk($streams->getProducts(), $event->getSalesChannelContext());
            }
        }

        if ($this->hasReviewCount($this->salesChannelContext)) {
            foreach ($event->getCrossSellings()->getElements() as $element) {
                $this->zenReviewCountService->enrichProducts($element->getProducts()->getElements());
            }
        }
    }

    public function handleListingRequest(ProductListingCriteriaEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        $this->zenProductCardEnrichmentService->addAssociations($event->getCriteria(), $event->getSalesChannelContext());
    }

    public function handleSearchRequest(ProductSearchCriteriaEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        $this->zenProductCardEnrichmentService->addAssociations($event->getCriteria(), $event->getSalesChannelContext());
    }

    public function onListingResult(ProductListingResultEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $context = $event->getSalesChannelContext();

        if (!$this->hasReviewCount($context)) {
            return;
        }

        $this->zenReviewCountService->enrichProducts($event->getResult()->getEntities()->getElements());
    }

    public function onWishlistPageLoaded(WishlistPageLoadedEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $context = $event->getSalesChannelContext();

        if ($this->hasCardVariantSwitch()) {
            $page = $event->getPage();
            $wishlist = $page->getWishlist();

            if ($wishlist !== null) {
                $products = $wishlist->getProductListing()->getEntities();
                $this->productVariantsLoaderService->loadVariantsBulk($products, $context);
            }
        }

        if ($this->hasReviewCount($context)) {
            $wishlist = $event->getPage()->getWishlist();

            if ($wishlist !== null) {
                $this->zenReviewCountService->enrichProducts(
                    $wishlist->getProductListing()->getEntities()->getElements()
                );
            }
        }
    }

    public function onGuestWishlistPageletLoaded(GuestWishlistPageletLoadedEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $context = $event->getSalesChannelContext();
        $products = $event->getPagelet()->getSearchResult()->getProducts();

        if ($products && $this->hasCardVariantSwitch()) {
            $this->productVariantsLoaderService->loadVariantsBulk($products, $context);
        }

        if ($products && $this->hasReviewCount($context)) {
            $this->zenReviewCountService->enrichProducts($products->getElements());
        }
    }

    public function handleWishlistRequest(WishListPageProductCriteriaEvent|GuestWishListPageletProductCriteriaEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($event->getSalesChannelContext());

        $this->zenProductCardEnrichmentService->addAssociations($event->getCriteria(), $event->getSalesChannelContext());
    }

    private function hasCardVariantSwitch(): ?bool
    {
        $cardVariantSwitchValue = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-position', $this->salesChannelContext, $this->themeId);
        $cardVariantSwitchValueMobile = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-position-mobile', $this->salesChannelContext, $this->themeId);

        return !in_array($cardVariantSwitchValue, [null, 'none', 'hidden'], true) || !in_array($cardVariantSwitchValueMobile, [null, 'none', 'hidden'], true);
    }

    private function hasReviewCount(SalesChannelContext $context): bool
    {
        if (!$this->systemConfigService->get('core.listing.showReview', $context->getSalesChannelId())) {
            return false;
        }

        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($context);

        return (bool) $this->zenThemeEnvironmentHelperService->getThemeConfigValue(
            'zen-product-listing-card-rating-count',
            $context,
            $themeId
        );
    }
}
