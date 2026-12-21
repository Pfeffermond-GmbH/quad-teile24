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

class ShippingOrderAclPrivileges
{
    /**
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('order.viewer', [
                'pickware_shipping_shipment:read',
                'pickware_shipping_shipment_order_mapping:read',
                'pickware_shipping_document_shipment_mapping:read',
                'pickware_shipping_document_tracking_code_mapping:read',
                'pickware_shipping_carrier:read',
                'pickware_shipping_tracking_code:read',
                'pickware_document:read',
                'pickware_document_type:read',
                'pickware_shipping_order_address_customs_identification_number:read',
                'pickware_shipping_customs_identification_number:read',
                'country:read',
                // Read only: the batch label modal shows the stored carrier, editing the config stays a settings privilege.
                'pickware_shipping_shipping_method_config:read',
            ]),
            new AclPrivilegeMapping('order.editor', [
                'pickware_shipping_shipment:update',
                'pickware_shipping_shipment_order_mapping:update',
                'pickware_shipping_document_shipment_mapping:update',
                'pickware_shipping_document_tracking_code_mapping:update',
                'pickware_shipping_carrier:update',
                'pickware_shipping_tracking_code:update',
                'pickware_document:update',
                'pickware_document_type:update',
                'pickware_shipping_order_address_customs_identification_number:update',
                'pickware_shipping_customs_identification_number:update',
            ]),
            new AclPrivilegeMapping('order.creator', [
                'pickware_shipping_shipment:create',
                'pickware_shipping_shipment_order_mapping:create',
                'pickware_shipping_document_shipment_mapping:create',
                'pickware_shipping_document_tracking_code_mapping:create',
                'pickware_shipping_carrier:create',
                'pickware_shipping_tracking_code:create',
                'pickware_document:create',
                'pickware_document_type:create',
                'pickware_shipping_order_address_customs_identification_number:create',
                'pickware_shipping_customs_identification_number:create',
            ]),
            new AclPrivilegeMapping('order.deleter', [
                'pickware_shipping_shipment:delete',
                'pickware_shipping_shipment_order_mapping:delete',
                'pickware_shipping_document_shipment_mapping:delete',
                'pickware_shipping_document_tracking_code_mapping:delete',
                'pickware_shipping_carrier:delete',
                'pickware_shipping_tracking_code:delete',
                'pickware_document:delete',
                'pickware_document_type:delete',
                // No delete on the number itself: OrphanedCustomsIdentificationNumberCleanupSubscriber drops orphans.
                'pickware_shipping_order_address_customs_identification_number:delete',
            ]),
        ];
    }
}
