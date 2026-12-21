<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\LockingBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1790064244AddLockExpirationIndex extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1790064244;
    }

    public function update(Connection $connection): void
    {
        // The only index was the primary key on `key_id`, so pruning expired locks scanned the whole table and took
        // next-key locks on every row of it.
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_locking_lock`
                ADD INDEX `pickware_locking_lock.idx.key_expiration` (`key_expiration`),
                ALGORITHM=INPLACE, LOCK=NONE;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
