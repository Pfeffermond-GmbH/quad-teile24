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

/**
 * @deprecated Kept only so released versions of other packages can detect whether the installed shipping bundle
 * supports typed customs identification numbers at all. Will be removed in 4.0.0.
 */
class CustomsIdentificationNumberAvailability
{
    public function areTypedCustomsIdentificationNumbersAvailable(): bool
    {
        return true;
    }
}
