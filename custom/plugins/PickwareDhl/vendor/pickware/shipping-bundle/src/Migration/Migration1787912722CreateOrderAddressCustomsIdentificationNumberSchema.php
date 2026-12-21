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

class Migration1787912722CreateOrderAddressCustomsIdentificationNumberSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1787912722;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_order_address_customs_identification_number` (
                    `id` BINARY(16) NOT NULL,
                    `customs_identification_number_id` BINARY(16) NOT NULL,
                    `order_address_id` BINARY(16) NOT NULL,
                    `order_address_version_id` BINARY(16) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_order_address_customs_id_number.number_address`
                        (`customs_identification_number_id`, `order_address_id`, `order_address_version_id`),
                    CONSTRAINT `fk.pw_shipping_order_address_customs_id_number.number`
                        FOREIGN KEY (`customs_identification_number_id`)
                        REFERENCES `pickware_shipping_customs_identification_number` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk.pw_shipping_order_address_customs_id_number.order_address`
                        FOREIGN KEY (`order_address_id`, `order_address_version_id`)
                        REFERENCES `order_address` (`id`, `version_id`)
                        ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
