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

use Pickware\ShippingBundle\Shipment\Address;
use Shopware\Core\Framework\Context;

interface LocationMerchantAddressResolver
{
    /**
     * @return Address|null null when the location does not exist
     */
    public function resolveMerchantAddressOfLocation(
        string $locationId,
        string $salesChannelId,
        Context $context,
    ): ?Address;

    /**
     * @return Address|null null when no default return location applies
     */
    public function resolveMerchantAddressOfDefaultReturnLocation(string $salesChannelId, Context $context): ?Address;
}
