<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Shopware\Core\Content\Product\Events\ProductCrossSellingStreamCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductCrossSellingIdsCriteriaEvent;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Storefront\Theme\ThemeConfigValueAccessor;
use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSearchCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSuggestCriteriaEvent;
use Shopware\Storefront\Page\Wishlist\WishListPageProductCriteriaEvent;


class ProductListingSubscriber implements EventSubscriberInterface
{
    /**
     * @var SalesChannelContext
     */
    private $salesChannelContext;

    /**
     * @var string
     */
    private $pluginName = 'zenitPlatformHorizon';

    /**
     * @var ThemeConfigValueAccessor
     */
    private $themeConfigAccessor;

    /**
     * @var EntityRepository
     */
    private $themeRepository;

    /**
     * @var string
     */
    private $themeId;

    public function __construct(ThemeConfigValueAccessor $themeConfigAccessor, EntityRepository $themeRepository)
    {
        $this->themeConfigAccessor = $themeConfigAccessor;
        $this->themeRepository = $themeRepository;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductSuggestCriteriaEvent::class => 'handleSuggestRequest',
            ProductCrossSellingIdsCriteriaEvent::class => 'handleCrossSellingRequest',
            ProductCrossSellingStreamCriteriaEvent::class => 'handleCrossSellingLoadRequest',
            ProductListingCriteriaEvent::class => 'handleListingRequest',
            ProductSearchCriteriaEvent::class => 'handleSearchRequest',
            WishListPageProductCriteriaEvent::class => 'handleWishlistRequest'
        ];
    }

    public function handleCrossSellingRequest(ProductCrossSellingIdsCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch() || $this->hasQuickView()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media.media');
        }
    }

    public function handleCrossSellingLoadRequest(ProductCrossSellingStreamCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch() || $this->hasQuickView()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media.media');
        }
    }

    public function handleListingRequest(ProductListingCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch() || $this->hasQuickView()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media.media');
        }
    }

    public function handleSuggestRequest(ProductSuggestCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch() || $this->hasQuickView()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media');
        }
    }

    public function handleSearchRequest(ProductSearchCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch() || $this->hasQuickView()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media.media');
        }
    }

    public function handleWishlistRequest(WishListPageProductCriteriaEvent $event)
    {
        $this->salesChannelContext = $event->getSalesChannelContext();
        $this->themeId = $this->getThemeIdByTechnicalName($this->pluginName, $event->getContext());

        if ($this->hasCardImgSwitch()) {
            $criteria = $event->getCriteria();
            $criteria->addAssociation('media.media');
        }
    }

    private function getThemeIdByTechnicalName(string $technicalName, Context $context): ?string
    {
        return $this->themeRepository->searchIds(
            (new Criteria())->addFilter(new EqualsFilter('technicalName', $technicalName)),
            $context
        )->firstId();
    }

    private function hasCardImgSwitch(): ?bool
    {
        $cardImgSwitchValue = $this->themeConfigAccessor->get('zen-product-listing-card-img-switch', $this->salesChannelContext, $this->themeId);

        return $cardImgSwitchValue !== null and $cardImgSwitchValue !== 'none';
    }

    private function hasQuickView(): ?bool
    {
        $quickViewSwitchValue = $this->themeConfigAccessor->get('zen-product-listing-card-actions-quickview', $this->salesChannelContext, $this->themeId);

        return $quickViewSwitchValue !== null and $quickViewSwitchValue !== 'none';
    }
}
