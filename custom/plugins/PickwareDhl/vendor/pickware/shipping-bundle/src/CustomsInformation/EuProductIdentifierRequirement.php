<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation;

use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumberType;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Shopware\Core\Framework\Context;

class EuProductIdentifierRequirement
{
    public function __construct(
        private readonly EuropeanUnionMembership $europeanUnionMembership,
    ) {}

    public function isRequiredForShipment(ShipmentBlueprint $shipmentBlueprint, Context $context): bool
    {
        $receiverAddress = $shipmentBlueprint->getReceiverAddress();
        if ($receiverAddress->getCustomsIdentificationNumberOfType(CustomsIdentificationNumberType::Vat) !== null) {
            return false;
        }

        return $this->europeanUnionMembership->isMemberState($receiverAddress->getCountryIso(), $context)
            && !$this->europeanUnionMembership->isMemberState(
                $shipmentBlueprint->getSenderAddress()->getCountryIso(),
                $context,
            );
    }
}
