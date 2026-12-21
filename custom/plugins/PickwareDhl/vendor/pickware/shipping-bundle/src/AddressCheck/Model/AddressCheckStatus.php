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

enum AddressCheckStatus: string
{
    case FormatChecked = 'format_checked';
    /** The rules found nothing, but the carrier, which can check the address, has not answered yet or failed. */
    case CarrierCheckPending = 'carrier_check_pending';
    case ConfirmedByCarrier = 'confirmed_by_carrier';
    case PossiblyInvalid = 'possibly_invalid';
    case Invalid = 'invalid';
    case ManuallyConfirmed = 'manually_confirmed';
}
