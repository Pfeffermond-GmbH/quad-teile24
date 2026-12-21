<?php
declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Product\Events\ProductSearchCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSuggestCriteriaEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class SearchCategoryFilterSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService
    ){}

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
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $request = $event->getRequest();
        $criteria = $event->getCriteria();

        $raw = $request->query->get('cat');

        if ($raw === null || $raw === '') {
            return;
        }

        // normalize to array and drop everything that is not a valid uuid (nested arrays, garbage)
        $cat = array_values(array_filter(
            is_array($raw) ? $raw : [$raw],
            static fn ($id): bool => is_string($id) && Uuid::isValid($id)
        ));

        if ($cat === []) {
            return;
        }

        $criteria->addFilter(new EqualsAnyFilter('product.categoryTree', $cat));
    }
}
