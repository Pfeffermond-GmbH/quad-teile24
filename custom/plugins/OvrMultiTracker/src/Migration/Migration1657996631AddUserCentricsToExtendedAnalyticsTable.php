<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1657996631AddUserCentricsToExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1657996631;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add usercentrics_id VARCHAR(50) NOT NULL DEFAULT '' after consent_manager_automatic;
SQL;
        $connection->executeStatement($sql);

        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add usercentrics_draft BOOLEAN NOT NULL DEFAULT false after usercentrics_id;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
