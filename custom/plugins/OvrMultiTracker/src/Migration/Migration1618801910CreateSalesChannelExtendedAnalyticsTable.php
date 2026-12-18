<?php declare(strict_types=1);

namespace OvrMultiTracker\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1618801910CreateSalesChannelExtendedAnalyticsTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1618801910;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS `sales_channel_extended_analytics`
(
    `id` BINARY(16) NOT NULL,
    `sales_channel_id` BINARY(16) NOT  NULL,
    `privacy_mode` INT NOT NULL DEFAULT 0,
    `google_analytics_four` BOOLEAN NOT NULL DEFAULT true,
    `google_tag_manager_id` VARCHAR(50) NOT NULL DEFAULT '',
    `google_tag_manager_active` BOOLEAN NOT NULL DEFAULT false,
    `google_optimize_id` VARCHAR(50) NOT NULL DEFAULT '',
    `google_optimize_active` BOOLEAN NOT NULL DEFAULT false,
    `google_ads_conversion_id` VARCHAR(50) NOT NULL DEFAULT '',
    `google_ads_conversion_label` VARCHAR(50) NOT NULL DEFAULT '',
    `google_ads_conversion_active` BOOLEAN NOT NULL DEFAULT false,
    `hotjar_id` VARCHAR(50) NOT NULL DEFAULT '',
    `hotjar_active` BOOLEAN NOT NULL DEFAULT false,
    `facebook_pixel_id` VARCHAR(50) NOT NULL DEFAULT '',
    `facebook_pixel_active` BOOLEAN NOT NULL DEFAULT false,
    `microsoft_clarity_id` VARCHAR(50) NOT NULL DEFAULT '',
    `microsoft_clarity_active` BOOLEAN NOT NULL DEFAULT false,
    `bing_ads_uet_id` VARCHAR(50) NOT NULL DEFAULT '',
    `bing_ads_active` BOOLEAN NOT NULL DEFAULT false,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3),
    PRIMARY KEY (`id`),
    CONSTRAINT `fk.sales_channel_extended_analytics.sales_channel_id` FOREIGN KEY (`sales_channel_id`)
    REFERENCES `sales_channel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
);
SQL;

        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
