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

class AclPrivilegeMapping
{
    /**
     * @param string $requiredPrivilege The privilege key that a role must already have (e.g. 'order.viewer')
     * @param list<string> $additionalPrivileges The privileges to add to roles that have the required privilege
     *        (e.g. ['pickware_erp_warehouse:read', 'pickware_erp_order_pickability:read'])
     */
    public function __construct(
        public readonly string $requiredPrivilege,
        public readonly array $additionalPrivileges,
    ) {}
}
