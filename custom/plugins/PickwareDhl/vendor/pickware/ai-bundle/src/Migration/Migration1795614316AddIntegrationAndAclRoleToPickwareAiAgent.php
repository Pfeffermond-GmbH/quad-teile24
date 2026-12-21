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

class Migration1795614316AddIntegrationAndAclRoleToPickwareAiAgent extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795614316;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_ai_agent`
                    ADD COLUMN `integration_id` BINARY(16) NULL AFTER `event_types`,
                    ADD COLUMN `acl_role_id` BINARY(16) NULL AFTER `integration_id`,
                    ADD UNIQUE INDEX `pickware_ai_agent.uidx.integration` (`integration_id`),
                    ADD UNIQUE INDEX `pickware_ai_agent.uidx.acl_role` (`acl_role_id`),
                    ADD CONSTRAINT `pickware_ai_agent.fk.integration`
                        FOREIGN KEY (`integration_id`)
                        REFERENCES `integration` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    ADD CONSTRAINT `pickware_ai_agent.fk.acl_role`
                        FOREIGN KEY (`acl_role_id`)
                        REFERENCES `acl_role` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
