<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

use Pickware\ShippingBundle\Shipment\Address;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlPickupLocation
{
    private const POST_OFFICE_STREETS = [
        'Postfiliale',
        'Paketshop',
        'Deutsche Post Filiale',
    ];
    private const PACKSTATION_STREET = 'Packstation';

    /**
     * A post office or parcel shop, identified by its number in the house number field.
     */
    public static function isPostOffice(Address $address): bool
    {
        return mb_strtoupper($address->getCountryIso()) === 'DE'
            && in_array($address->getStreet(), self::POST_OFFICE_STREETS, true)
            && ctype_digit($address->getHouseNumber());
    }

    public static function isPackstation(Address $address): bool
    {
        return mb_strtoupper($address->getCountryIso()) === 'DE'
            && $address->getStreet() === self::PACKSTATION_STREET;
    }
}
