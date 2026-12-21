<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1794575756CreateOrderAddressCheckSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794575756;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_order_address_check` (
                    `id` BINARY(16) NOT NULL,
                    `order_id` BINARY(16) NOT NULL,
                    `order_version_id` BINARY(16) NOT NULL,
                    `status` VARCHAR(255) NOT NULL,
                    `findings` JSON NOT NULL,
                    `carrier_technical_name` VARCHAR(255) NULL,
                    `checked_at` DATETIME(3) NULL,
                    `address_hash` VARCHAR(255) NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE INDEX `uidx.pw_shipping_order_address_check.order` (`order_id`, `order_version_id`),
                    CONSTRAINT `fk.pw_shipping_order_address_check.order`
                        FOREIGN KEY (`order_id`, `order_version_id`)
                        REFERENCES `order` (`id`, `version_id`)
                        ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
