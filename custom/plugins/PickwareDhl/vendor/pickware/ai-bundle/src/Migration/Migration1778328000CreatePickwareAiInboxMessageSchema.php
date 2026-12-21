<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1778328000CreatePickwareAiInboxMessageSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1778328000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_ai_agent` (
                `technical_name` VARCHAR(255) NOT NULL,
                `label` JSON NOT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`technical_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_ai_inbox_message` (
                `id` BINARY(16) NOT NULL,
                `subject` JSON NOT NULL,
                `summary` JSON NULL,
                `body` LONGTEXT NOT NULL,
                `agent_technical_name` VARCHAR(255) NULL,
                `agent_snapshot` JSON NOT NULL,
                `state_id` BINARY(16) NOT NULL,
                `assigned_user_id` BINARY(16) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                INDEX `pickware_ai_inbox_message.idx.assignment` (`assigned_user_id`, `state_id`),
                INDEX `pickware_ai_inbox_message.idx.agent` (`agent_technical_name`),
                INDEX `pickware_ai_inbox_message.idx.list` (`state_id`, `created_at`),
                CONSTRAINT `pickware_ai_inbox_message.fk.state`
                    FOREIGN KEY (`state_id`)
                    REFERENCES `state_machine_state` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `pickware_ai_inbox_message.fk.assigned_user`
                    FOREIGN KEY (`assigned_user_id`)
                    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `pickware_ai_inbox_message.fk.agent`
                    FOREIGN KEY (`agent_technical_name`)
                    REFERENCES `pickware_ai_agent` (`technical_name`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_ai_inbox_message_action` (
                `id` BINARY(16) NOT NULL,
                `message_id` BINARY(16) NOT NULL,
                `position` INT NOT NULL,
                `technical_name` VARCHAR(255) NOT NULL,
                `label` JSON NOT NULL,
                `target_agent_technical_name` VARCHAR(255) NULL,
                `payload` JSON NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE INDEX `pickware_ai_inbox_message_action.uidx.message_position` (`message_id`, `position`),
                INDEX `pickware_ai_inbox_message_action.idx.target_agent` (`target_agent_technical_name`),
                CONSTRAINT `pickware_ai_inbox_message_action.fk.message`
                    FOREIGN KEY (`message_id`)
                    REFERENCES `pickware_ai_inbox_message` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_ai_inbox_message_action.fk.target_agent`
                    FOREIGN KEY (`target_agent_technical_name`)
                    REFERENCES `pickware_ai_agent` (`technical_name`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_ai_inbox_message_step` (
                `id` BINARY(16) NOT NULL,
                `message_id` BINARY(16) NOT NULL,
                `position` INT NOT NULL,
                `label` JSON NOT NULL,
                `description` LONGTEXT NULL,
                `confidence_score` INT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE INDEX `pickware_ai_inbox_message_step.uidx.message_position` (`message_id`, `position`),
                CONSTRAINT `pickware_ai_inbox_message_step.fk.message`
                    FOREIGN KEY (`message_id`)
                    REFERENCES `pickware_ai_inbox_message` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_ai_inbox_message_context_element` (
                `id` BINARY(16) NOT NULL,
                `message_id` BINARY(16) NOT NULL,
                `position` INT NOT NULL,
                `type` VARCHAR(255) NOT NULL,
                `label` JSON NULL,
                `payload` JSON NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE INDEX `pickware_ai_inbox_message_context_element.uidx.message_position` (`message_id`, `position`),
                CONSTRAINT `pickware_ai_inbox_message_context_element.fk.message`
                    FOREIGN KEY (`message_id`)
                    REFERENCES `pickware_ai_inbox_message` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
