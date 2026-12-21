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
 * Resolves the merchant (receiver) address for return shipments. Ranks below the shipping method's alternative
 * sender address and above the FallbackMerchantAddressResolver.
 */
interface ReturnShipmentMerchantAddressResolver
{
    /**
     * @return Address|null null when this resolver does not apply, so the cascade continues with the fallback. A
     *     non-null address is used as-is, even when all of its fields are empty.
     */
    public function resolveMerchantAddress(string $orderId, string $salesChannelId, Context $context): ?Address;
}
