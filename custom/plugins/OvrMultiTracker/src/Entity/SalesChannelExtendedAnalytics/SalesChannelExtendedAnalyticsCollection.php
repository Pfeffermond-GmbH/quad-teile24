<?php


namespace OvrMultiTracker\Entity\SalesChannelExtendedAnalytics;


use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

class SalesChannelExtendedAnalyticsCollection extends EntityCollection
{
    /**
     * @method void              add(SalesChannelExtendedAnalyticsEntity $entity)
     * @method void              set(string $key, SalesChannelExtendedAnalyticsEntity $entity)
     * @method SalesChannelExtendedAnalyticsEntity[]    getIterator()
     * @method SalesChannelExtendedAnalyticsEntity[]    getElements()
     * @method SalesChannelExtendedAnalyticsEntity|null get(string $key)
     * @method SalesChannelExtendedAnalyticsEntity|null first()
     * @method SalesChannelExtendedAnalyticsEntity|null last()
     */
    protected function getExpectedClass(): string
    {
        return SalesChannelExtendedAnalyticsEntity::class;
    }
}