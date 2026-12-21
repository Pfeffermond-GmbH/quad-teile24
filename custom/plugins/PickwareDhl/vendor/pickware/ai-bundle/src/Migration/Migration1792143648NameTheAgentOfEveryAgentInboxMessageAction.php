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
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1792143648NameTheAgentOfEveryAgentInboxMessageAction extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792143648;
    }

    /**
     * An action without a target agent is now one the shop carries out itself, so an action that was handed to the
     * agent that sent its message names that agent from now on. The Pickware agent's actions keep no target: the shop
     * carries them out.
     *
     * Small wherever this runs: inbox messages can only exist behind the agents development feature flag so far. The
     * join runs over the primary key of `pickware_ai_inbox_message`.
     */
    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_ai_inbox_message_action` AS `action`
                INNER JOIN `pickware_ai_inbox_message` AS `message`
                    ON `message`.`id` = `action`.`message_id`
                SET `action`.`target_agent_id` = `message`.`agent_id`
                WHERE
                    `action`.`target_agent_id` IS NULL
                    AND `message`.`agent_id` IS NOT NULL
                    AND `message`.`agent_id` != :pickwareAgentId
                SQL,
            ['pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
