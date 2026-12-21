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

class Migration1791805765CreatePickwareAgent extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1791805765;
    }

    public function update(Connection $connection): void
    {
        // Active, so the shop hands it the answers to its inbox messages; with no schedule and no events nothing else starts it.
        $connection->executeStatement(
            <<<'SQL'
                INSERT INTO `pickware_ai_agent` (
                    `id`,
                    `label`,
                    `active`,
                    `task`,
                    `timezone`,
                    `created_at`
                ) VALUES (
                    :id,
                    :label,
                    1,
                    :task,
                    'UTC',
                    UTC_TIMESTAMP(3)
                )
                ON DUPLICATE KEY UPDATE `id` = `id`
                SQL,
            [
                'id' => AgentDefinition::PICKWARE_AGENT_ID_BIN,
                'label' => '{"de-DE":"Pickware","en-GB":"Pickware","de":"Pickware","en":"Pickware"}',
                'task' => 'Reserved system agent run by Pickware.',
            ],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
