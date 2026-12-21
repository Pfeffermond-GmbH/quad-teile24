<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\FeatureFlag;

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;

/**
 * Gates the entire shipping-bundle administration UI. Inactive by default.
 *   - technical dependencies that ship the shipping bundle (e.g. erp-bundle) do not need to activate and show shipping
 *   - actual shipping adapters (e.g. ups-bundle) activate it as usual
 */
class ShippingBundleFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-shipping-bundle.feature.shipping-bundle';

    public function __construct()
    {
        parent::__construct(name: self::NAME, isActiveOnPremises: false, isDeactivatableByFeaturePlan: false);
    }
}
