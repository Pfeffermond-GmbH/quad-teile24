<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1665425976AddTagManagerDataLayerToExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1665425976;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_tag_manager_data_layer_active BOOLEAN NOT NULL DEFAULT false after google_tag_manager_active;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
