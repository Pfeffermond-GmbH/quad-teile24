<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Blueprint;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class ShipmentBlueprintCreationRequestCarrierServices
{
    public function __construct(
        public ?CashOnDeliveryRequest $cashOnDelivery = null,
    ) {}

    /**
     * Requests cash on delivery for the Shipment Blueprint. When eligible, Blueprint creation adds the full Order
     * amount to the Carrier configuration and keeps the Shipment in one Delivery Parcel.
     */
    public static function cashOnDelivery(): self
    {
        return new self(
            cashOnDelivery: new CashOnDeliveryRequest(),
        );
    }
}
