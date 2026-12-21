<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\GraphQl\AccessScope;

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;

// `shipping_labels:write` also grants `order:update` because creating a label copies its tracking codes onto the order.
final class ShippingLabelsAccessScope implements GraphQLAccessScope
{
    public function technicalName(): string
    {
        return 'shipping_labels';
    }

    public function readAclPrivileges(): array
    {
        return [
            'pickware_shipping_shipment:read',
            'pickware_shipping_tracking_code:read',
            'pickware_document:read',
        ];
    }

    public function writeAclPrivileges(): array
    {
        return [
            'pickware_shipping_carrier:read',
            'shipping_method:read',
            'pickware_document:create',
            'pickware_shipping_document_shipment_mapping:create',
            'pickware_shipping_document_tracking_code_mapping:create',
            'pickware_shipping_shipment:create',
            'pickware_shipping_shipment:update',
            'pickware_shipping_shipment_order_mapping:create',
            'pickware_shipping_tracking_code:create',
            'order:update',
        ];
    }

    public function deprecated(): bool
    {
        return false;
    }

    public function replacementTechnicalName(): ?string
    {
        return null;
    }
}
