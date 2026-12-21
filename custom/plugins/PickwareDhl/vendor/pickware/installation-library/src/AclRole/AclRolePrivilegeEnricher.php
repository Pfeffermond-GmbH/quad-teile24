<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\AclRole;

use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

class AclRolePrivilegeEnricher
{
    private EntityManager $entityManager;

    public function __construct(EntityManager $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Ensures that all ACL roles containing a required privilege also contain the specified additional privileges.
     * This is idempotent — privileges that already exist on a role are not added again.
     *
     * @param list<AclPrivilegeMapping> ...$privilegeMappingLists
     */
    public function ensureAdditionalPrivileges(Context $context, array ...$privilegeMappingLists): void
    {
        $privilegeMappings = array_merge(...$privilegeMappingLists);

        /** @var EntityCollection<AclRoleEntity> $roles */
        $roles = $this->entityManager->findAll(AclRoleDefinition::class, $context);

        $updatePayload = [];
        foreach ($roles as $role) {
            $privileges = $role->getPrivileges();
            $modified = false;

            foreach ($privilegeMappings as $mapping) {
                if (!in_array($mapping->requiredPrivilege, $privileges, true)) {
                    continue;
                }

                foreach ($mapping->additionalPrivileges as $additionalPrivilege) {
                    if (!in_array($additionalPrivilege, $privileges, true)) {
                        $privileges[] = $additionalPrivilege;
                        $modified = true;
                    }
                }
            }

            if ($modified) {
                $updatePayload[] = [
                    'id' => $role->getId(),
                    'privileges' => $privileges,
                ];
            }
        }

        if (count($updatePayload) > 0) {
            // Writing to acl_role requires system scope because Shopware's EntityProtectionValidator
            // rejects writes in user scope. This method can be called in user scope (e.g. during a
            // manual plugin update via the Administration).
            $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($updatePayload): void {
                $this->entityManager->update(AclRoleDefinition::class, $updatePayload, $context);
            });
        }
    }
}
