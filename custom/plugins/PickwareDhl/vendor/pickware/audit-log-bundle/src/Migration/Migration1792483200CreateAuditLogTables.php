<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1792483200CreateAuditLogTables extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792483200;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                CREATE TABLE IF NOT EXISTS `pickware_audit_log_entry` (
                    `id` BINARY(16) NOT NULL,
                    `type` VARCHAR(64) NOT NULL,
                    `action` VARCHAR(255) NULL,
                    `actor_type` VARCHAR(64) NOT NULL,
                    `actor_id` BINARY(16) NULL,
                    `actor_snapshot` JSON NOT NULL,
                    `via_type` VARCHAR(64) NULL,
                    `via_id` BINARY(16) NULL,
                    `via_snapshot` JSON NULL,
                    `context` JSON NULL,
                    `trace_id` CHAR(32) NULL,
                    `started_at` DATETIME(3) NOT NULL,
                    `finished_at` DATETIME(3) NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    INDEX `pickware_audit_log_entry.idx.actor` (`actor_type`, `actor_id`, `created_at`),
                    INDEX `pickware_audit_log_entry.idx.via` (`via_type`, `via_id`, `created_at`),
                    INDEX `pickware_audit_log_entry.idx.created_at` (`created_at`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,
        );
        $connection->executeStatement(
            <<<'SQL'
                CREATE TABLE IF NOT EXISTS `pickware_audit_log_entity_change` (
                    `id` BINARY(16) NOT NULL,
                    `entry_id` BINARY(16) NOT NULL,
                    `entity_name` VARCHAR(64) NOT NULL,
                    `entity_id` BINARY(16) NULL,
                    `primary_key` JSON NOT NULL,
                    `operation` VARCHAR(8) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    INDEX `pickware_audit_log_entity_change.idx.entity` (`entity_name`, `entity_id`, `created_at`),
                    CONSTRAINT `pickware_audit_log_entity_change.fk.entry`
                        FOREIGN KEY (`entry_id`)
                        REFERENCES `pickware_audit_log_entry` (`id`)
                        ON DELETE CASCADE
                        ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
