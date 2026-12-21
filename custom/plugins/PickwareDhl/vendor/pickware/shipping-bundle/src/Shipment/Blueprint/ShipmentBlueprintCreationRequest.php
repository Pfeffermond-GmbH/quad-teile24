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

use LogicException;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;

final class ShipmentBlueprintCreationRequest
{
    private ShipmentBlueprintCreationRequestCarrierServices $carrierServices;
    private ?ShipmentBlueprintOverride $shipmentBlueprintOverride = null;

    /**
     * @param string|null $orderId null creates a blueprint without an order, which then requires a sales channel ID
     */
    public function __construct(
        public readonly ?string $orderId,
        public readonly ShippingDirection $shippingDirection,
        public readonly ShipmentBlueprintCreationRequestItemSelection $itemSelection,
        public readonly ?string $shippingMethodId = null,
        public readonly ?Address $senderAddress = null,
        public readonly ?Address $receiverAddress = null,
        public readonly bool $skipParcelRepacking = false,
        /**
         * Merchant address of the fulfilling location. Ranks below an explicit sender or receiver address and below
         * the shipping method's alternative sender address, but above the common sender address.
         */
        public readonly ?Address $locationMerchantAddress = null,
        public readonly ?string $salesChannelId = null,
        /**
         * Shopware customer address used as customer address when no explicit customer address is given. Ranks above
         * the order delivery address.
         */
        public readonly ?string $customerAddressId = null,
    ) {
        if ($orderId === null && $salesChannelId === null) {
            throw new LogicException('A shipment blueprint creation request without an order requires a sales channel ID.');
        }
        if ($orderId !== null && $itemSelection->getProductQuantities() !== null) {
            throw new LogicException('A product selection is only supported for shipment blueprints without an order.');
        }
        $this->carrierServices = new ShipmentBlueprintCreationRequestCarrierServices();
    }

    public function withCarrierServices(ShipmentBlueprintCreationRequestCarrierServices $carrierServices): self
    {
        $this->carrierServices = $carrierServices;

        return $this;
    }

    public function getCarrierServices(): ShipmentBlueprintCreationRequestCarrierServices
    {
        return $this->carrierServices;
    }

    /**
     * Creates the blueprint for the override's carrier and shipment config instead of the shipping method's. All
     * other settings of the shipping method, e.g. parcel packing and addresses, still apply.
     */
    public function withShipmentBlueprintOverride(?ShipmentBlueprintOverride $shipmentBlueprintOverride): self
    {
        $this->shipmentBlueprintOverride = $shipmentBlueprintOverride;

        return $this;
    }

    public function getShipmentBlueprintOverride(): ?ShipmentBlueprintOverride
    {
        return $this->shipmentBlueprintOverride;
    }
}
