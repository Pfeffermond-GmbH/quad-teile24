<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaCollection;
use Shopware\Core\Content\Product\SalesChannel\Detail\AbstractProductDetailRoute;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Storefront\Page\Product\QuickView\MinimalQuickViewPageLoadedEvent;
use Shopware\Storefront\Page\Product\QuickView\MinimalQuickViewPageCriteriaEvent;

class QuickViewSubscriber implements EventSubscriberInterface
{
    /**
     * @var AbstractProductDetailRoute
     */
    protected $productDetailRoute;

    private $payPalExpressCheckoutDataService = null;

    public function __construct(private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService, AbstractProductDetailRoute $productDetailRoute, $payPalExpressCheckoutDataService = null)
    {
        $this->productDetailRoute = $productDetailRoute;
        $this->payPalExpressCheckoutDataService = $payPalExpressCheckoutDataService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            MinimalQuickViewPageLoadedEvent::class => 'onMinimalQuickViewPageLoaded',
            MinimalQuickViewPageCriteriaEvent::class => 'onMinimalQuickViewCriteriaLoaded',
        ];
    }

    public function onMinimalQuickViewPageLoaded(MinimalQuickViewPageLoadedEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $page = $event->getPage();
        $product = $page->getProduct();
        $productId = $product->getId();

        // mirror the core CMS image-gallery resolver: build a cover-first gallery order as a view-model
        // (new collection as extension, product.media itself stays sorted by position untouched)
        $media = $product->getMedia();
        $cover = $product->getCover();

        if ($media !== null && $media->count() > 0) {
            $orderedMedia = $media;

            if ($cover !== null && $cover->getId() !== null) {
                $orderedMedia = new ProductMediaCollection(array_merge(
                    [$cover->getId() => $cover],
                    $media->getElements()
                ));
            }

            $product->addExtension('zenitQuickviewGalleryMedia', $orderedMedia);
        }

        $criteria = (new Criteria())
            ->addAssociation('manufacturer.media')
            ->addAssociation('options.group')
            ->addAssociation('properties.group')
            ->addAssociation('mainCategories.category');

        $criteria
            ->getAssociation('media')
            ->addSorting(new FieldSorting('position'));

        $criteriaResult = $this->productDetailRoute->load($productId, new Request, $event->getSalesChannelContext(), $criteria);
        $page->configuratorSettings = $criteriaResult->getConfigurator();

        //make PayPal Express Checkout work in quickview
        if($this->payPalExpressCheckoutDataService) {
            $expressCheckoutButtonData = $this->payPalExpressCheckoutDataService->buildExpressCheckoutButtonData($event->getSalesChannelContext(), true);

            if ($expressCheckoutButtonData) {
                //this will only take effect for the quickview
                $expressCheckoutButtonData->setListingEnabled(true);

                $swagPayPalExpressCheckoutSubscriberClass = 'Swag\\PayPal\\Checkout\\ExpressCheckout\\ExpressCheckoutSubscriber';

                if (class_exists($swagPayPalExpressCheckoutSubscriberClass)) {
                    $constantName = $swagPayPalExpressCheckoutSubscriberClass . '::PAYPAL_EXPRESS_CHECKOUT_BUTTON_DATA_EXTENSION_ID';

                    $extensionId = constant($constantName);

                    $page->addExtension($extensionId, $expressCheckoutButtonData);
                }
            }
        }
    }

    public function onMinimalQuickViewCriteriaLoaded(MinimalQuickViewPageCriteriaEvent $event): void
    {
        $event->getCriteria()->addAssociation('media.media');
    }
}
