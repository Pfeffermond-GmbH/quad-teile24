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

class Migration1783939234CreateCountrySpecificTariffNumberSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1783939234;
    }

    public function update(Connection $connection): void
    {
        // '' instead of NULL for the default entry: unique keys ignore NULL, allowing multiple defaults per product.
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `pickware_shipping_country_specific_tariff_number` (
                `id` BINARY(16) NOT NULL,
                `product_id` BINARY(16) NOT NULL,
                `product_version_id` BINARY(16) NOT NULL,
                `country_iso_code` CHAR(2) NOT NULL DEFAULT \'\',
                `tariff_number` VARCHAR(255) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq.pw_shipping_country_specific_tariff_number.product_country`
                    (`product_id`, `product_version_id`, `country_iso_code`),
                CONSTRAINT `fk.pw_shipping_country_specific_tariff_number.product`
                    FOREIGN KEY (`product_id`, `product_version_id`)
                    REFERENCES `product` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void {}
}
