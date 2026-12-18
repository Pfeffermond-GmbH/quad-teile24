<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1650554480AddSplitGoogleAnalyticsToExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1650554480;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_analytics_four_id VARCHAR(50) NOT NULL DEFAULT '' after privacy_mode;
SQL;
        $connection->executeStatement($sql);

        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_analytics_four_active BOOLEAN NOT NULL DEFAULT false after google_analytics_four_id;
SQL;
        $connection->executeStatement($sql);

        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_analytics_universal_id VARCHAR(50) NOT NULL DEFAULT '' after google_analytics_four_active;
SQL;
        $connection->executeStatement($sql);

        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_analytics_universal_active BOOLEAN NOT NULL DEFAULT false after google_analytics_universal_id;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
