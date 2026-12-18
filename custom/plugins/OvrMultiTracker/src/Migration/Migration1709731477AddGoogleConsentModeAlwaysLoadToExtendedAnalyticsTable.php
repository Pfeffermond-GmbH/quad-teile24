<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1709731477AddGoogleConsentModeAlwaysLoadToExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1709731477;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
    alter table sales_channel_extended_analytics
	add google_consent_mode_always_load BOOLEAN NOT NULL DEFAULT false after privacy_mode;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
