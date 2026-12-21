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

class Migration1790611164AddNumberToInboxMessage extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1790611164;
    }

    /**
     * A migration cannot draw from the number range, so existing messages get a number derived from their id instead.
     * Messages can only exist behind the agents development feature flag so far, so the table is small wherever this
     * runs.
     */
    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_inbox_message`
                    ADD COLUMN `number` VARCHAR(255) NULL
                SQL,
        );

        $connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_ai_inbox_message`
                SET `number` = LEFT(LOWER(HEX(`id`)), 9)
                WHERE `number` IS NULL
                SQL,
        );

        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_inbox_message`
                    CHANGE COLUMN `number` `number` VARCHAR(255) NOT NULL
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
