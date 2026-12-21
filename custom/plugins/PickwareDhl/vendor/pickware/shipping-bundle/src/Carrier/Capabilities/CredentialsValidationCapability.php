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

interface CredentialsValidationCapability
{
    /**
     * Checks the credentials in the given carrier configuration against the carrier's API. The configuration does not
     * have to be saved, so that a merchant can check credentials before saving them.
     */
    public function validateCredentials(Config $carrierConfig, Context $context): CredentialsValidationResult;
}
