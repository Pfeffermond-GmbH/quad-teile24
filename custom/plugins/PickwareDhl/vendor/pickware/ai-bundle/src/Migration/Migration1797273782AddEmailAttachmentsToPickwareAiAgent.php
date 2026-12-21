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

class Migration1797273782AddEmailAttachmentsToPickwareAiAgent extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1797273782;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_ai_agent` ADD COLUMN `email_attachments_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `email_trigger_enabled`',
        );
        // The runtime reads an agent registered before the setting as receiving attachments, so the shop agrees with it.
        $connection->executeStatement(
            'UPDATE `pickware_ai_agent` SET `email_attachments_enabled` = 1 WHERE `email_trigger_enabled` = 1',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
