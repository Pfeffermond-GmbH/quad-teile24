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

class Migration1788183117AddInboxMessageTypeAndActionsDescription extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1788183117;
    }

    /**
     * Rewrites and rebuilds `pickware_ai_inbox_message` once each. Only agents write inbox messages,
     * and only behind the `pickware-ai.dev.agents` development feature flag, which is off in every
     * production shop — so the table holds a handful of rows on a development installation and none
     * anywhere else. Once agents ship, this table grows with agent runs and a migration must not
     * touch its rows any more.
     */
    public function update(Connection $connection): void
    {
        // Both columns are appended rather than positioned: a column inserted mid-table forfeits
        // instant `ADD COLUMN` and rewrites every row instead, and the physical order means nothing
        // to the DAL. `type` is added nullable so the rows written before this migration can be
        // filled below instead of the column carrying a default nothing else needs.
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_inbox_message`
                    ADD COLUMN `type` VARCHAR(255) NULL,
                    ADD COLUMN `actions_description` JSON NULL
                SQL,
        );

        // Every message written before this migration asked its reader for something.
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_ai_inbox_message`
                SET `type` = 'contribution-required'
                WHERE `type` IS NULL
                SQL,
        );

        // One statement for both, so the table is rebuilt once rather than twice. The index mirrors
        // the existing list index because the inbox offers the type as a sort key next to the
        // creation date.
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_inbox_message`
                    MODIFY `type` VARCHAR(255) NOT NULL,
                    ADD INDEX `pickware_ai_inbox_message.idx.type_list` (`type`, `created_at`)
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
