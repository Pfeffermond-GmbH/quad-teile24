<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1660643832AddOrderConfigurationVersion extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1660643832;
    }

    public function update(Connection $connection): void
    {
        // The table is recreated instead of altered because altering it is neither possible on databases that
        // enforce a primary key nor repeatable on shops where an earlier run of this migration aborted (#15577).
        // All OrderConfigurations are discarded either way, the indexer creates them again after the update.
        $connection->executeStatement('DROP TABLE IF EXISTS `pickware_shopware_extensions_order_configuration`;');
        $connection->executeStatement(
            'CREATE TABLE `pickware_shopware_extensions_order_configuration` (
                `id` BINARY(16) NOT NULL,
                `version_id` BINARY(16) NOT NULL,
                `order_id` BINARY(16) NOT NULL,
                `order_version_id` BINARY(16) NOT NULL,
                `primary_order_transaction_id` BINARY(16) NULL,
                `primary_order_transaction_version_id` BINARY(16) NULL,
                `primary_order_delivery_id` BINARY(16) NULL,
                `primary_order_delivery_version_id` BINARY(16) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`, `version_id`),
                UNIQUE INDEX `pickware_sw_ext_o_configuration.uidx.order` (`order_id`, `order_version_id`),
                CONSTRAINT `pickware_sw_ext_o_configuration.fk.order`
                    FOREIGN KEY (`order_id`, `order_version_id`)
                    REFERENCES `order` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_sw_ext_o_configuration.fk.transaction`
                    FOREIGN KEY (`primary_order_transaction_id`, `primary_order_transaction_version_id`)
                    REFERENCES `order_transaction` (`id`, `version_id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `pickware_sw_ext_o_configuration.fk.delivery`
                    FOREIGN KEY (`primary_order_delivery_id`, `primary_order_delivery_version_id`)
                    REFERENCES `order_delivery` (`id`, `version_id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
