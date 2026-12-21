<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier\Capabilities;

use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFinding;
use Pickware\ShippingBundle\Config\Config;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Shopware\Core\Framework\Context;

interface AddressVerificationCapability
{
    /**
     * Lets the carrier check the receiver address of the shipment blueprint without creating a label.
     *
     * @return ImmutableCollection<AddressCheckFinding> the findings about the receiver address, with the carrier's
     *     technical name as source
     */
    public function verifyReceiverAddress(
        ShipmentBlueprint $shipmentBlueprint,
        Config $carrierConfig,
        Context $context,
    ): ImmutableCollection;
}
