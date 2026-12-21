<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Migration;

use Doctrine\DBAL\Connection;
use function Pickware\AclBundle\Acl\addFeaturePermissionToAclRolesWithPrivilege;
use Pickware\ShippingBundle\FeaturePermission\PickwareShippingFeaturePermissionsProvider;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Keeps what existing ACL roles may do: whoever could change the system config configures the carriers. Merchants
 * restrict the roles afterwards.
 */
class Migration1792745507GrantConfigureCarriersFeaturePermission extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792745507;
    }

    public function update(Connection $connection): void
    {
        addFeaturePermissionToAclRolesWithPrivilege(
            connection: $connection,
            technicalName: PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE,
            requiredPrivilege: 'system_config:update',
            privileges: [
                'pickware_shipping_carrier:read',
                'sales_channel:read',
                'pickware_shipping_carrier_configuration:read',
                'pickware_shipping_carrier_configuration:create',
                'pickware_shipping_carrier_configuration:update',
                'pickware_shipping_carrier_configuration:delete',
            ],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
