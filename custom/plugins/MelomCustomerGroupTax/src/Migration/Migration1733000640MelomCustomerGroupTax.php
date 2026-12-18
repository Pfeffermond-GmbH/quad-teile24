<?php declare(strict_types=1);

namespace Melomate\CustomerGroupTax\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1733000640MelomCustomerGroupTax extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1733000640;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS `melom_customer_group_tax` (
            `customer_group_id` BINARY(16) NOT NULL,
            `tax_id` BINARY(16) DEFAULT NULL,
            `force_tax` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME(3) NOT NULL,
            `updated_at` DATETIME(3) NULL,
            PRIMARY KEY (`customer_group_id`),
            CONSTRAINT `fk.melom_customer_group_tax.tax_id` FOREIGN KEY (`tax_id`) REFERENCES `tax` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL;

        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
