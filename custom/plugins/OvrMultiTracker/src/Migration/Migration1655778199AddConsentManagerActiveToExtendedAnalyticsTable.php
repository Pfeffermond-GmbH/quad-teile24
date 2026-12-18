<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1655778199AddConsentManagerActiveToExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1655778199;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add consent_manager_automatic BOOLEAN NOT NULL DEFAULT false after consent_manager_id;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
