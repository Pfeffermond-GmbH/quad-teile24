<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\AddressCheck\Model;

enum AddressCheckFindingField: string
{
    case Street = 'street';
    case HouseNumber = 'house_number';
    case ZipCode = 'zip_code';
    case City = 'city';
    case Country = 'country';
    case Packstation = 'packstation';
    case Address = 'address';
}
