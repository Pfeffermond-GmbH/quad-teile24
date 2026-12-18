<?php declare(strict_types=1);

namespace OvrMultiTracker;

use Doctrine\DBAL\Connection;
use OvrMultiTracker\Service\DatabaseService;
use OvrMultiTracker\Service\UpdateService;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;

class OvrMultiTracker extends Plugin
{
    public function activate(ActivateContext $activateContext): void
    {
        /**
         * @var DatabaseService $databaseService
         */
        $databaseService = $this->container->get(DatabaseService::class);
        $databaseService->createExtendedAnalyticsForExistingSalesChannels();
        $updateService = $this->getUpdateService();
        $updateService->copyShopwareAnalyticsId($activateContext->getContext());
        $updateService->disableShopwareAnalytics();
        parent::activate($activateContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);
        if ($uninstallContext->keepUserData()) {
            return;
        }
        $connection = $this->container->get(Connection::class);
        $connection->executeStatement('DROP TABLE IF EXISTS `sales_channel_extended_analytics`;');
    }

    public function postUpdate(UpdateContext $updateContext): void
    {
        $updateService = $this->getUpdateService();
        $updateService->copyShopwareAnalyticsId($updateContext->getContext());
        $updateService->disableShopwareAnalytics();
        parent::update($updateContext);
    }

    private function getUpdateService() : UpdateService{
        $salesChannelRepo = $this->container->get('sales_channel.repository');
        $connection = $this->container->get('Doctrine\DBAL\Connection');
        return new UpdateService($salesChannelRepo, $connection);
    }
}