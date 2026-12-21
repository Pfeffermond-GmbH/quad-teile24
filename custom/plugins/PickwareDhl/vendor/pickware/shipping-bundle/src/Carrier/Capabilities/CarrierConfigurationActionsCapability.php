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

use Pickware\ShippingBundle\Config\Config;
use Shopware\Core\Framework\Context;

interface CarrierConfigurationActionsCapability
{
    /**
     * Executes an action of the carrier's configuration description with the possibly unsaved configuration of the
     * form, e.g. importing the contract data from the carrier.
     *
     * @return array<string, mixed> the values to put into the form, keyed by field name, a null value empties the field
     */
    public function executeConfigurationAction(string $actionName, Config $carrierConfig, Context $context): array;
}
