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

class Migration1792593948CreateCarrierConfigurationSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792593948;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_shipping_carrier`
                    ADD COLUMN `central_configuration_migrated_at` DATETIME(3) NULL
                        AFTER `supports_importer_of_records_address`,
                    ADD COLUMN `configuration_description` JSON NULL
                        AFTER `central_configuration_migrated_at`;
                SQL,
        );
        $connection->executeStatement(
            <<<SQL
                CREATE TABLE IF NOT EXISTS `pickware_shipping_carrier_configuration` (
                    `id` BINARY(16) NOT NULL,
                    `carrier_technical_name` VARCHAR(255) NOT NULL,
                    `sales_channel_id` BINARY(16) NULL,
                    `configuration_key` VARCHAR(255) NOT NULL,
                    `configuration_value` JSON NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq.pw_shipping_carrier_configuration.key_sales_channel`
                        (`carrier_technical_name`, `configuration_key`, `sales_channel_id`),
                    CONSTRAINT `fk.pw_shipping_carrier_configuration.carrier`
                        FOREIGN KEY (`carrier_technical_name`)
                        REFERENCES `pickware_shipping_carrier` (`technical_name`)
                        ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk.pw_shipping_carrier_configuration.sales_channel`
                        FOREIGN KEY (`sales_channel_id`)
                        REFERENCES `sales_channel` (`id`)
                        ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
