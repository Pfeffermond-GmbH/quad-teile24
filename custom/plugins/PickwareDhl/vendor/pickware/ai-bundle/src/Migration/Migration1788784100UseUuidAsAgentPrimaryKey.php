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

class Migration1788784100UseUuidAsAgentPrimaryKey extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1788784100;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent`
                ADD COLUMN `id` BINARY(16) NULL FIRST;',
        );
        $connection->executeStatement(
            'UPDATE `pickware_ai_agent`
                SET `id` = UNHEX(REPLACE(UUID(), \'-\', \'\'));',
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message`
                ADD COLUMN `agent_id` BINARY(16) NULL,
                ADD INDEX `pickware_ai_inbox_message.idx.agent_id` (`agent_id`);',
        );
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message_action`
                ADD COLUMN `target_agent_id` BINARY(16) NULL,
                ADD INDEX `pickware_ai_inbox_message_action.idx.target_agent_id` (`target_agent_id`);',
        );

        $connection->executeStatement(
            'UPDATE `pickware_ai_inbox_message` AS `message`
                INNER JOIN `pickware_ai_agent` AS `agent`
                    ON `agent`.`technical_name` = `message`.`agent_technical_name`
                SET `message`.`agent_id` = `agent`.`id`;',
        );
        $connection->executeStatement(
            'UPDATE `pickware_ai_inbox_message_action` AS `action`
                INNER JOIN `pickware_ai_agent` AS `agent`
                    ON `agent`.`technical_name` = `action`.`target_agent_technical_name`
                SET `action`.`target_agent_id` = `agent`.`id`;',
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message`
                DROP FOREIGN KEY `pickware_ai_inbox_message.fk.agent`,
                DROP INDEX `pickware_ai_inbox_message.idx.agent`;',
        );
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message_action`
                DROP FOREIGN KEY `pickware_ai_inbox_message_action.fk.target_agent`,
                DROP INDEX `pickware_ai_inbox_message_action.idx.target_agent`;',
        );
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent`
                DROP PRIMARY KEY,
                MODIFY COLUMN `id` BINARY(16) NOT NULL,
                ADD PRIMARY KEY (`id`),
                ADD UNIQUE INDEX `pickware_ai_agent.uidx.technical_name` (`technical_name`);',
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message`
                DROP COLUMN `agent_technical_name`,
                ADD CONSTRAINT `pickware_ai_inbox_message.fk.agent_id`
                    FOREIGN KEY (`agent_id`)
                    REFERENCES `pickware_ai_agent` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;',
        );
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_inbox_message_action`
                DROP COLUMN `target_agent_technical_name`,
                ADD CONSTRAINT `pickware_ai_inbox_message_action.fk.target_agent_id`
                    FOREIGN KEY (`target_agent_id`)
                    REFERENCES `pickware_ai_agent` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
