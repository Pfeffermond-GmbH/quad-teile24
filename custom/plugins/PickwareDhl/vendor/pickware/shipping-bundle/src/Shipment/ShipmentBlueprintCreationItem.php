<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintOverride;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ShipmentBlueprintCreationItem
{
    /**
     * @param list<array{productId: string, quantity: int}>|null $productsInParcel An array of products to filter the parcel items by.
     */
    public function __construct(
        public readonly string $orderId,
        public readonly ShipmentBlueprintCreationConfiguration $configuration,
        public readonly ?array $productsInParcel = null,
        public readonly ?ShipmentBlueprintOverride $shipmentBlueprintOverride = null,
    ) {}
}
