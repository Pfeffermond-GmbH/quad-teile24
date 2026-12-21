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

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class ShipmentOrderAssignmentValidationException extends ShipmentException
{
    public static function shipmentNotFound(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sendung nicht gefunden',
                'en' => 'Shipment not found',
            ],
            'detail' => [
                'de' => 'Die Sendung wurde nicht gefunden. Lade die Seite neu.',
                'en' => 'The shipment was not found. Reload the page.',
            ],
        ]));
    }

    public static function shipmentCancelled(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sendung storniert',
                'en' => 'Shipment cancelled',
            ],
            'detail' => [
                'de' => 'Die Sendung ist storniert und kann keiner Bestellung zugeordnet werden.',
                'en' => 'The shipment is cancelled and cannot be assigned to an order.',
            ],
        ]));
    }

    public static function shipmentAlreadyAssignedToOrder(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sendung bereits zugeordnet',
                'en' => 'Shipment already assigned',
            ],
            'detail' => [
                'de' => 'Die Sendung ist bereits einer Bestellung zugeordnet.',
                'en' => 'The shipment is already assigned to an order.',
            ],
        ]));
    }

    public static function orderNotFound(string $orderId): self
    {
        return new self(parent::orderNotFound($orderId)->serializeToJsonApiError());
    }
}
