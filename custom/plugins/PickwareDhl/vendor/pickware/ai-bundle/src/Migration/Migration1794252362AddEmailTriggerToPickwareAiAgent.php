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

class Migration1794252362AddEmailTriggerToPickwareAiAgent extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794252362;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent` ADD COLUMN `email_trigger_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `event_types`',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
