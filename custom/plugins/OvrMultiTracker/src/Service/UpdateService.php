<?php

namespace OvrMultiTracker\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class UpdateService
{
    private $storefrontSalesChannelTypeId = "8a243080f92e4c719546314b577cf82b";
    /**
     * @var EntityRepository
     */
    private $salesChannelRepo;
    /**
     * @var Connection
     */
    private $connection;

    public function __construct(EntityRepository $salesChannelRepo, Connection $connection)
    {
        $this->salesChannelRepo = $salesChannelRepo;
        $this->connection = $connection;
    }

    public function disableShopwareAnalytics()
    {
        $query = <<<'SQL'
                UPDATE sales_channel_analytics
                SET active = false
SQL;

        $this->connection->executeStatement($query);
    }

    public function copyShopwareAnalyticsId(Context $context)
    {
        $salesChannelEntities = $this->salesChannelRepo->search(
            (new Criteria())->addFilter(new EqualsFilter('typeId', $this->storefrontSalesChannelTypeId)),
            $context
        )->getEntities();

        foreach ($salesChannelEntities as $salesChannelEntity) {
            $salesChannelAnalytics = $salesChannelEntity->getAnalytics();
            if (!$salesChannelAnalytics) {
                continue;
            }
            $gaId = $salesChannelAnalytics->getTrackingId();
            $gaActive = $salesChannelAnalytics->isActive();
            if (!$gaId || !$gaActive) {
                continue;
            }
            $ga4Regex = '/^G\-/';
            if (preg_match($ga4Regex, $gaId)) {
                $query = <<<'SQL'
                UPDATE sales_channel_extended_analytics
                SET google_analytics_four_active = true
                WHERE sales_channel_id = unhex(:salesChannelId)
                and google_analytics_four_id = '';
SQL;
                $this->connection->executeStatement($query, [
                    'salesChannelId' => $salesChannelEntity->getId()
                ], [Types::STRING]);

                $query = <<<'SQL'
                UPDATE sales_channel_extended_analytics
                SET google_analytics_four_id = :gaId
                WHERE sales_channel_id = unhex(:salesChannelId)
                and google_analytics_four_id = '';
SQL;
                $this->connection->executeStatement($query, [
                    'gaId' => $gaId,
                    'salesChannelId' => $salesChannelEntity->getId()
                ], [Types::STRING, Types::STRING]);
            }
        }
    }
}