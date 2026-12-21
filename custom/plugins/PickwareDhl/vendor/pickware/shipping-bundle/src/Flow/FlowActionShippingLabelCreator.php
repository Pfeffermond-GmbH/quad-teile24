<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Flow;

use Shopware\Core\Framework\Context;

/**
 * Creates the shipping labels of an order for a Flow action. A Flow action has no error UX and must not abort the flow,
 * so implementations log failures and business-level skips instead of throwing.
 */
interface FlowActionShippingLabelCreator
{
    public function createShippingLabelsForOrder(string $orderId, Context $context): void;
}
