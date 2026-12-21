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

class Migration1778576660CreateEndOfDayReportSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1778576660;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `pickware_shipping_end_of_day_report` (
                `id` BINARY(16) NOT NULL,
                `carrier_technical_name` VARCHAR(255) NOT NULL,
                `from_date` DATETIME(3) NOT NULL,
                `to_date` DATETIME(3) NOT NULL,
                `status` VARCHAR(32) NOT NULL,
                `confirmed_shipment_count` INT(11) NOT NULL DEFAULT 0,
                `errors` JSON NULL,
                `created_by_id` BINARY(16) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                KEY `idx.pickware_shipping_end_of_day_report.carrier_technical_name` (`carrier_technical_name`),
                KEY `idx.pickware_shipping_end_of_day_report.from_to_date` (`from_date`, `to_date`),
                CONSTRAINT `fk.pickware_shipping_end_of_day_report.carrier_technical_name`
                    FOREIGN KEY (`carrier_technical_name`) REFERENCES `pickware_shipping_carrier` (`technical_name`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.pickware_shipping_end_of_day_report.created_by_id`
                    FOREIGN KEY (`created_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `pickware_shipping_end_of_day_report_document` (
                `id` BINARY(16) NOT NULL,
                `end_of_day_report_id` BINARY(16) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `position` INT(11) NOT NULL DEFAULT 0,
                `pdf_document_id` BINARY(16) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                KEY `idx.pw_shipping_eod_report_document.report_id` (`end_of_day_report_id`),
                CONSTRAINT `fk.pw_shipping_eod_report_document.report_id`
                    FOREIGN KEY (`end_of_day_report_id`) REFERENCES `pickware_shipping_end_of_day_report` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.pw_shipping_eod_report_document.pdf_document_id`
                    FOREIGN KEY (`pdf_document_id`) REFERENCES `pickware_document` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void {}
}
