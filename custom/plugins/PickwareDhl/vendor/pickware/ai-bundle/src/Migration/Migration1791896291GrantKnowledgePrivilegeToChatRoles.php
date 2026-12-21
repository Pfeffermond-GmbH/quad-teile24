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
use function Pickware\AclBundle\Acl\addFeaturePermissionToAclRolesWithPrivilege;
use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1791896291GrantKnowledgePrivilegeToChatRoles extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1791896291;
    }

    public function update(Connection $connection): void
    {
        addFeaturePermissionToAclRolesWithPrivilege(
            $connection,
            technicalName: PickwareAiFeaturePermissionsProvider::KNOWLEDGE_PRIVILEGE,
            requiredPrivilege: PickwareAiFeaturePermissionsProvider::CHAT_PRIVILEGE,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
