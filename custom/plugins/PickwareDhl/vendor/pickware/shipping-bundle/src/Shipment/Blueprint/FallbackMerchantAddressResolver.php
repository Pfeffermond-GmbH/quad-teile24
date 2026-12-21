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

/**
 * Last rung of the merchant address cascade in both shipping directions, replacing the common shipping config sender
 * address.
 */
interface FallbackMerchantAddressResolver
{
    /**
     * @return Address|null null when this resolver does not apply, so the common shipping config sender address is
     *     used. A non-null address is used as-is, even when all of its fields are empty.
     */
    public function resolveMerchantAddress(string $salesChannelId, Context $context): ?Address;
}
