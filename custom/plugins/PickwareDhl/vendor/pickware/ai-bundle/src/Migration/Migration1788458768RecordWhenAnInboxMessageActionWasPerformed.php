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
use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionDefinition;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1788458768RecordWhenAnInboxMessageActionWasPerformed extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1788458768;
    }

    /**
     * Touches no row of `pickware_ai_inbox_message_action`. The table holds one row per action an agent
     * offered on an inbox message, so it grows with agent activity — an agent may subscribe to per-order
     * events — and a large customer's copy is to be assumed at hundreds of thousands of rows once agents
     * ship. Both columns are therefore appended rather than positioned, which keeps `ADD COLUMN` instant
     * instead of rewriting every row, and no foreign key is added: MySQL performs that in place only with
     * `foreign_key_checks` disabled and would otherwise rebuild the whole table under an exclusive lock
     * while the shop is being updated. Nothing reads the performing user through this column.
     */
    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_inbox_message_action`
                    ADD COLUMN `performed_at` DATETIME(3) NULL,
                    ADD COLUMN `performed_by_user_id` BINARY(16) NULL
                SQL,
        );

        // Performing an action writes the row it was chosen on, which the inbox permission could only read so far.
        \Pickware\AclBundle\Acl\addPrivilegesToAclRolesWithPrivilege(
            $connection,
            privileges: [InboxMessageActionDefinition::ENTITY_NAME . ':update'],
            requiredPrivilege: PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
