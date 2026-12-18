<?php


namespace OvrMultiTracker\Subscriber;


use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ProductListingCriteriaEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            ProductListingCriteriaEvent::class => 'onProductListingCriteriaEvent'
        ];
    }

    public function onProductListingCriteriaEvent(ProductListingCriteriaEvent $event)
    {
        $event->getCriteria()
            ->addAssociation('categories')
            ->addAssociation('categoriesRo')
            ->addAssociation('mainCategories');
    }
}