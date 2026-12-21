<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Acl;

use Pickware\InstallationLibrary\AclRole\AclPrivilegeMapping;

class ShippingProductAclPrivileges
{
    /**
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('product.viewer', [
                'pickware_shipping_country_specific_tariff_number:read',
                'country:read',
            ]),
            new AclPrivilegeMapping('product.editor', [
                'pickware_shipping_country_specific_tariff_number:update',
                'country:read',
            ]),
            new AclPrivilegeMapping('product.creator', [
                'pickware_shipping_country_specific_tariff_number:create',
                'country:read',
            ]),
            new AclPrivilegeMapping('product.deleter', [
                'pickware_shipping_country_specific_tariff_number:delete',
                'country:read',
            ]),
        ];
    }
}
