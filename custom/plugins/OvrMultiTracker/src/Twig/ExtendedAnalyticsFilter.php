<?php

namespace OvrMultiTracker\Twig;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class ExtendedAnalyticsFilter extends AbstractExtension
{
    /**
     * @var EntityRepository
     */
    private $extendedAnalyticsRepo;


    public function __construct(EntityRepository $extendedAnalyticsRepo)
    {
        $this->extendedAnalyticsRepo = $extendedAnalyticsRepo;
    }

    public function getFilters()
    {
        return [
            new TwigFilter('ovr_extended_analytics_by_sales_channel_id', [$this, 'getExtendedAnalyticsBySalesChannelId']),
        ];
    }

    public function getExtendedAnalyticsBySalesChannelId($salesChannelId)
    {
        if(!$salesChannelId){
            return '';
        }
        $criteria = (new Criteria())->addFilter(new EqualsFilter('salesChannelId', $salesChannelId));
        return $this->extendedAnalyticsRepo->search($criteria, \Shopware\Core\Framework\Context::createDefaultContext())->first();
    }
}