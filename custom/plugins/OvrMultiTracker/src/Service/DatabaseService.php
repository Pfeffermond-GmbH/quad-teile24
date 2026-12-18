<?php


namespace OvrMultiTracker\Service;


use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Doctrine\DBAL\Connection;

class DatabaseService
{
    /**
     * @var EntityRepository
     */
    private $extendedAnalyticsRepo;
    /**
     * @var EntityRepository
     */
    private $salesChannelRepo;

    private $storefrontSalesChannelTypeId = "8a243080f92e4c719546314b577cf82b";
    /**
     * @var Connection
     */
    private $connection;

    public function __construct(EntityRepository $extendedAnalyticsRepo, EntityRepository $salesChannelRepo, Connection $connection)
    {
        $this->extendedAnalyticsRepo = $extendedAnalyticsRepo;
        $this->salesChannelRepo = $salesChannelRepo;
        $this->connection = $connection;
    }

    public function createExtendedAnalyticsForExistingSalesChannels()
    {
        $salesChannelCriteria = (new Criteria())
            ->addFilter(new EqualsFilter('typeId', $this->storefrontSalesChannelTypeId))
            ->addAssociation('salesChannelExtendedAnalytics');
        $salesChannels = $this->salesChannelRepo->search($salesChannelCriteria, Context::createDefaultContext())
            ->getEntities();

        /**
         * @var SalesChannelEntity $salesChannel
         */
        foreach ($salesChannels as $salesChannel) {
            $existingExtendedAnalytics = $salesChannel->getExtension('salesChannelExtendedAnalytics');
            if ($existingExtendedAnalytics) {
                continue;
            }
            $this->extendedAnalyticsRepo->upsert([[
                'salesChannelId' => $salesChannel->getId()
            ]], Context::createDefaultContext());
        }
    }
}