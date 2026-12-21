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

class ShippingCustomerAclPrivileges
{
    /**
     * The customer module only exposes viewer and editor roles, so the editor role carries the create/update/delete
     * privileges.
     *
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('customer.viewer', [
                'pickware_shipping_customer_customs_identification_number:read',
                'pickware_shipping_customs_identification_number:read',
                'pickware_shipping_sender_customs_identification_number:read',
                'pickware_shipping_shipping_method_customs_identification_number:read',
                'country:read',
            ]),
            new AclPrivilegeMapping('customer.editor', [
                'pickware_shipping_customer_customs_identification_number:create',
                'pickware_shipping_customer_customs_identification_number:update',
                'pickware_shipping_customer_customs_identification_number:delete',
                'pickware_shipping_customs_identification_number:create',
                'pickware_shipping_customs_identification_number:update',
                'country:read',
            ]),
        ];
    }
}
