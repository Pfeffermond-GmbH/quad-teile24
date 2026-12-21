<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AclBundle\Acl;

use Doctrine\DBAL\Connection;

/**
 * Grants a feature permission that a bundle newly provides - its feature privilege, the Shopware permission role
 * privileges derived from it (`<technical name>.viewer`, `<technical name>.editor`, ...) and the entity privileges it
 * depends on - to all ACL roles that already hold $requiredPrivilege.
 *
 * Anchor $requiredPrivilege on the feature privilege of the parent feature permission, i.e. the technical name of the
 * `FeaturePermission` the new one declares as its dependency. Every role that can already use the parent feature then
 * gains the new feature, while roles unrelated to it stay untouched.
 *
 * @param list<string> $privileges The entity privileges the feature permission depends on
 */
function addFeaturePermissionToAclRolesWithPrivilege(
    Connection $connection,
    string $technicalName,
    string $requiredPrivilege,
    array $privileges = [],
): void {
    addPrivilegesToAclRolesWithPrivilege(
        $connection,
        privileges: [
            $technicalName,
            ...array_map(
                fn(string $permissionRole) => sprintf('%s.%s', $technicalName, $permissionRole),
                AclRoleFactory::SHOPWARE_PERMISSION_ROLES,
            ),
            ...$privileges,
        ],
        requiredPrivilege: $requiredPrivilege,
    );
}

/**
 * Grants the given privileges to all ACL roles that already hold $requiredPrivilege. Roles that already hold one of
 * the privileges keep it exactly once, and no privilege is ever revoked.
 *
 * Anchor $requiredPrivilege on a feature privilege to grant entity privileges that this feature permission has started
 * to depend on: only the roles that (still) hold the feature gain the additional entity privileges.
 *
 * @param list<string> $privileges
 */
function addPrivilegesToAclRolesWithPrivilege(
    Connection $connection,
    array $privileges,
    string $requiredPrivilege,
): void {
    foreach ($privileges as $privilege) {
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `acl_role`
                SET `privileges` = JSON_ARRAY_APPEND(`privileges`, '$', :privilege)
                WHERE
                    JSON_CONTAINS(`privileges`, JSON_QUOTE(:requiredPrivilege))
                    AND NOT JSON_CONTAINS(`privileges`, JSON_QUOTE(:privilege))
                SQL,
            [
                'privilege' => $privilege,
                'requiredPrivilege' => $requiredPrivilege,
            ],
        );
    }
}
