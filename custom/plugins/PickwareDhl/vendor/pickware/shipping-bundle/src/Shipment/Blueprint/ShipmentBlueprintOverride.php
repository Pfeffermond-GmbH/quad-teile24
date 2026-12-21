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
final readonly class ShipmentBlueprintOverride
{
    /**
     * @param array<string, mixed> $shipmentConfig replaces the shipment config of the shipping method
     */
    public function __construct(
        private string $carrierTechnicalName,
        private array $shipmentConfig,
    ) {}

    /**
     * @param array{carrierTechnicalName: string, shipmentConfig?: array<string, mixed>} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            carrierTechnicalName: $array['carrierTechnicalName'],
            shipmentConfig: $array['shipmentConfig'] ?? [],
        );
    }

    public function getCarrierTechnicalName(): string
    {
        return $this->carrierTechnicalName;
    }

    /**
     * @return array<string, mixed>
     */
    public function getShipmentConfig(): array
    {
        return $this->shipmentConfig;
    }
}
