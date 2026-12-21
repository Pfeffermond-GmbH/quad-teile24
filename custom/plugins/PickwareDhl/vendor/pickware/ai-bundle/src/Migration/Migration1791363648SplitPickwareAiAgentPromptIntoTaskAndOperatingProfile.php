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

class Migration1791363648SplitPickwareAiAgentPromptIntoTaskAndOperatingProfile extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1791363648;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'UPDATE `pickware_ai_agent` SET `prompt` = \'\' WHERE `prompt` IS NULL',
        );
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_agent`
                    CHANGE COLUMN `prompt` `task` LONGTEXT NOT NULL,
                    ADD COLUMN `operating_profile` JSON NULL AFTER `task`
                SQL,
        );
        $connection->executeStatement(
            'UPDATE `pickware_ai_agent` SET `operating_profile` = \'{"schemaVersion":1,"entries":[]}\' WHERE `operating_profile` IS NULL',
        );
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent` MODIFY COLUMN `operating_profile` JSON NOT NULL',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
