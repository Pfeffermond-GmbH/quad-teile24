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
use Shopware\Core\Framework\Uuid\Uuid;

class AclRoleInstaller
{
    private EntityManager $entityManager;

    public function __construct(EntityManager $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Writes the ACL role and overwrites the privileges and the description of a role that already exists with that
     * name.
     *
     * @deprecated Use ensureAclRoleExists() instead.
     */
    public function installAclRole(AclRole $aclRole, Context $context): void
    {
        /** @var AclRoleEntity|null $existingAclRole */
        $existingAclRole = $this->entityManager->findOneBy(
            AclRoleDefinition::class,
            ['name' => $aclRole->getName()],
            $context,
        );
        $aclRoleId = $existingAclRole ? $existingAclRole->getId() : Uuid::randomHex();
        $payload = [
            'id' => $aclRoleId,
            'name' => $aclRole->getName(),
            'privileges' => $aclRole->getPrivileges(),
            'description' => $aclRole->getDescription(),
        ];

        $this->entityManager->upsert(AclRoleDefinition::class, [$payload], $context);
    }

    /**
     * Creates the ACL role only if no role with that name exists yet. A role that exists is not touched at all, so
     * privileges that were revoked or granted manually survive plugin updates. Privileges that the role's definition
     * gained after its creation have to be granted to existing roles by a migration.
     *
     * Pass $id to create the role with a well-known ID that later migrations and installation steps can refer to. A
     * role that already exists keeps its own ID.
     */
    public function ensureAclRoleExists(AclRole $aclRole, Context $context, ?string $id = null): void
    {
        $existingAclRole = $this->entityManager->findOneBy(
            AclRoleDefinition::class,
            ['name' => $aclRole->getName()],
            $context,
        );
        if ($existingAclRole !== null) {
            return;
        }

        $this->entityManager->create(
            AclRoleDefinition::class,
            [
                [
                    'id' => $id ?? Uuid::randomHex(),
                    'name' => $aclRole->getName(),
                    'privileges' => $aclRole->getPrivileges(),
                    'description' => $aclRole->getDescription(),
                ],
            ],
            $context,
        );
    }
}
