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

use LogicException;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;

final readonly class ShipmentCreationRequest
{
    /**
     * @param string|null $orderId null creates a shipment without an order, which then requires a sales channel ID
     */
    public function __construct(
        public ?string $orderId,
        public ShipmentBlueprint $shipmentBlueprint,
        public ShippingDirection $shippingDirection,
        public ?string $shipmentId = null,
        public ?string $salesChannelId = null,
    ) {
        if ($orderId === null && $salesChannelId === null) {
            throw new LogicException('A shipment creation request without an order requires a sales channel ID.');
        }
    }
}
