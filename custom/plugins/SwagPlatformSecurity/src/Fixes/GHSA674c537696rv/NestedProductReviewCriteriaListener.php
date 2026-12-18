<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA674c537696rv;

use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SalesChannel\Event\SalesChannelProcessCriteriaEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * GHSA-674c-5376-96rv: applies the product review visibility rules to nested criteria.
 *
 * `SalesChannelProductDefinition::processCriteria` restricts the `productReviews` association
 * to approved reviews plus the pending reviews of the logged-in customer, but returns early
 * for a criteria that is not the root criteria. `SalesChannelRepository` walks the nested
 * criteria too, so an association such as `children.productReviews` reached the reviews
 * without those rules.
 *
 * `SalesChannelRepository` dispatches this event for every criteria it walks, so the rules are
 * applied here on every level, the root criteria included. The root criteria is deliberately
 * not skipped: telling it apart needs `Criteria::getNestingLevel()`, which does not exist on
 * 6.6.0.0 - 6.6.5.x although those versions sit inside the version range of this fix. Those
 * versions have no early return in `processCriteria` either, so the core implementation
 * already restricts every level there, and re-adding the identical filter does not change the
 * result of the query.
 */
#[Package('inventory')]
class NestedProductReviewCriteriaListener implements EventSubscriberInterface
{
    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'sales_channel.' . ProductDefinition::ENTITY_NAME . '.process.criteria' => 'restrictNestedReviews',
        ];
    }

    public function restrictNestedReviews(SalesChannelProcessCriteriaEvent $event): void
    {
        $criteria = $event->getCriteria();

        if (!$criteria->hasAssociation('productReviews')) {
            return;
        }

        $activeReviewsFilter = new MultiFilter(MultiFilter::CONNECTION_OR, [new EqualsFilter('status', true)]);

        $customer = $event->getSalesChannelContext()->getCustomer();
        if ($customer !== null) {
            $activeReviewsFilter->addQuery(new EqualsFilter('customerId', $customer->getId()));
        }

        $criteria->getAssociation('productReviews')->addFilter($activeReviewsFilter);
    }
}
