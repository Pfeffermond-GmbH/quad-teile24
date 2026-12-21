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

use Pickware\FeatureFlagBundle\AbstractFeature;
use Pickware\FeatureFlagBundle\ActivatableFeature;
use Pickware\FeatureFlagBundle\FeatureFlagCollection;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\ShippingBundle\PickwareShippingBundle;

class ShippingFeature extends AbstractFeature implements ActivatableFeature
{
    public const NAME = 'Shipping';

    public function __construct()
    {
        parent::__construct(PickwareShippingBundle::FEATURE_PACKAGE_NAME, self::NAME);
    }

    public function isActive(FeatureFlagService $featureFlagService): bool
    {
        return $featureFlagService->isActive(ShippingBundleFeatureFlag::NAME);
    }

    public function activate(FeatureFlagCollection $featureFlags): void
    {
        $featureFlags->getByName(ShippingBundleFeatureFlag::NAME)?->enable();
    }
}
