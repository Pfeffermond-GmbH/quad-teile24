<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\FeatureFlag;

use Pickware\FeatureFlagBundle\FeatureActivation;
use Pickware\FeatureFlagBundle\FeatureActivationProvider;

class ShippingFeatureActivationProvider implements FeatureActivationProvider
{
    public function getFeatureActivations(): array
    {
        return [
            new FeatureActivation(
                package: 'PickwareShippingBundle',
                feature: 'Shipping',
                // @phpstan-ignore pickware.featureFlagOfOtherPackage (fallback for shipping-bundle releases without the activatable Shipping feature)
                fallbackFeatureFlag: 'pickware-shipping-bundle.feature.shipping-bundle',
            ),
        ];
    }
}
