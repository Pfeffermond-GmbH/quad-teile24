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

class Migration1788436217AddPickwareAiAgentEventTypes extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1788436217;
    }

    public function update(Connection $connection): void
    {
        // Deliberately not backfilled: an agent from before this column received every event, and now receives none until it subscribes — one run per event is too expensive to opt an existing agent into.
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent` ADD COLUMN `event_types` JSON NULL AFTER `schedule_timezone`;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
