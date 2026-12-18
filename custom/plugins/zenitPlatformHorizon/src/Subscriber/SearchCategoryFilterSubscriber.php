<?php
declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Shopware\Core\Content\Product\Events\ProductSearchCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSuggestCriteriaEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;

final class SearchCategoryFilterSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            ProductSearchCriteriaEvent::class => 'onSearch',
            ProductSuggestCriteriaEvent::class => 'onSuggest',
        ];
    }

    public function onSearch(ProductSearchCriteriaEvent $event): void
    {
        $this->applyCategoryFilter($event);
    }

    public function onSuggest(ProductSuggestCriteriaEvent $event): void
    {
        $this->applyCategoryFilter($event);
    }

    private function applyCategoryFilter($event): void
    {
        $request = $event->getRequest();
        $criteria = $event->getCriteria();

        $raw = $request->query->get('cat');

        if ($raw === null || $raw === '') {
            return;
        }

        // normalize to array
        $cat = is_array($raw) ? $raw : [$raw];

        $criteria->addFilter(new EqualsAnyFilter('product.categoryTree', $cat));
    }
}
