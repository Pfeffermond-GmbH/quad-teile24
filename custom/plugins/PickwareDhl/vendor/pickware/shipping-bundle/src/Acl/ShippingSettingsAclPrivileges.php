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

class ShippingSettingsAclPrivileges
{
    /**
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('shipping.viewer', [
                'pickware_shipping_customs_identification_number:read',
                'pickware_shipping_sender_customs_identification_number:read',
                'pickware_shipping_shipping_method_customs_identification_number:read',
                'country:read',
                'document_type:read',
            ]),
            new AclPrivilegeMapping('shipping.editor', [
                'pickware_shipping_customs_identification_number:update',
                'pickware_shipping_sender_customs_identification_number:update',
                'pickware_shipping_shipping_method_customs_identification_number:update',
                'country:read',
                'document_type:read',
            ]),
            new AclPrivilegeMapping('shipping.creator', [
                'pickware_shipping_customs_identification_number:create',
                'pickware_shipping_sender_customs_identification_number:create',
                'pickware_shipping_shipping_method_customs_identification_number:create',
                'country:read',
                'document_type:read',
            ]),
            new AclPrivilegeMapping('shipping.deleter', [
                'pickware_shipping_customs_identification_number:delete',
                'pickware_shipping_sender_customs_identification_number:delete',
                'pickware_shipping_shipping_method_customs_identification_number:delete',
                'country:read',
                'document_type:read',
            ]),
        ];
    }
}
