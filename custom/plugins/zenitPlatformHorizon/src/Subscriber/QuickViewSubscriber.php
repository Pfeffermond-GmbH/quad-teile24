<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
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

    /**
     * @var \Swag\PayPal\Checkout\ExpressCheckout\Service\PayPalExpressCheckoutDataService|null
     */
    private $payPalExpressCheckoutDataService = null;

    /**
     * @param \Swag\PayPal\Checkout\ExpressCheckout\Service\PayPalExpressCheckoutDataService|null $payPalExpressCheckoutDataService
     */
    public function __construct(AbstractProductDetailRoute $productDetailRoute, $payPalExpressCheckoutDataService = null)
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
        $page = $event->getPage();
        $product = $page->getProduct();
        $productId = $product->getId();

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

                if (class_exists(\Swag\PayPal\Checkout\ExpressCheckout\ExpressCheckoutSubscriber::class)) {
                    $extensionId = \constant(\Swag\PayPal\Checkout\ExpressCheckout\ExpressCheckoutSubscriber::class . '::PAYPAL_EXPRESS_CHECKOUT_BUTTON_DATA_EXTENSION_ID');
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
