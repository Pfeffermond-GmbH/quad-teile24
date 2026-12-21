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
use function Pickware\AclBundle\Acl\addPrivilegesToAclRolesWithPrivilege;
use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1792657567GrantAgentCreatePrivilegeToAgentRoles extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792657567;
    }

    public function update(Connection $connection): void
    {
        // Saving an agent draft of the chat creates the agent, which every role that may use the agents feature is
        // meant to be able to do.
        addPrivilegesToAclRolesWithPrivilege(
            $connection,
            privileges: [AgentDefinition::ENTITY_NAME . ':create'],
            requiredPrivilege: PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
