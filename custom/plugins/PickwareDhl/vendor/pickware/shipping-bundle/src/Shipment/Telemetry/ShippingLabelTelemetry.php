<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Telemetry;

use Pickware\UsageTelemetryContracts\TelemetryEvent;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ShippingLabelTelemetry
{
    public const EVENT_NAME = 'shop_metrics_shipping_label';
    public const SCHEMA_VERSION = 1;

    public static function createForShipmentsRejectedForTheReceiverAddress(int $numberOfShipments, string $carrierTechnicalName): TelemetryEvent
    {
        return new TelemetryEvent(
            self::EVENT_NAME,
            self::SCHEMA_VERSION,
            dimensions: ['carrier' => $carrierTechnicalName],
            measures: ['shipping_labels_rejected_for_receiver_address_in_period' => $numberOfShipments],
        );
    }
}
