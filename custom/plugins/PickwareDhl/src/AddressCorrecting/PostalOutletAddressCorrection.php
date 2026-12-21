<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\AddressCorrecting;

use Pickware\PickwareDhl\Api\DhlPickupLocation;
use Pickware\ShippingBundle\AddressCorrecting\AddressCorrecting;
use Pickware\ShippingBundle\Shipment\Address;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: 'pickware_shipping_bundle.address_correcting')]
class PostalOutletAddressCorrection implements AddressCorrecting
{
    public function correctAddress(Address $address): Address
    {
        if ($address->getStreet() !== 'Deutsche Post Filiale') {
            return $address;
        }
        $correctedAddress = $address->copy();
        $correctedAddress->setStreet('Postfiliale');

        return DhlPickupLocation::isPostOffice($correctedAddress) ? $correctedAddress : $address;
    }
}
