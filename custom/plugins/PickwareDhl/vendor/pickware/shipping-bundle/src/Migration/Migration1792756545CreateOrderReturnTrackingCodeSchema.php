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

class Migration1792756545CreateOrderReturnTrackingCodeSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792756545;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_order_return_tracking_code` (
                    `id` BINARY(16) NOT NULL,
                    `order_id` BINARY(16) NOT NULL,
                    `order_version_id` BINARY(16) NOT NULL,
                    `tracking_code` VARCHAR(255) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx.pw_shipping_order_return_tracking_code.order` (`order_id`, `order_version_id`),
                    INDEX `idx.pw_shipping_order_return_tracking_code.tracking_code` (`tracking_code`),
                    CONSTRAINT `fk.pw_shipping_order_return_tracking_code.order`
                        FOREIGN KEY (`order_id`, `order_version_id`)
                        REFERENCES `order` (`id`, `version_id`)
                        ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
