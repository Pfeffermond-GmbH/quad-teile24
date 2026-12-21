<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DebugBundle\FeatureFlag;

use Pickware\DebugBundle\PickwareDebugBundle;
use Pickware\FeatureFlagBundle\AbstractFeature;
use Pickware\FeatureFlagBundle\FeatureFlagService;

class TelemetryFeature extends AbstractFeature
{
    public const NAME = 'Telemetry';

    public function __construct()
    {
        parent::__construct(PickwareDebugBundle::FEATURE_PACKAGE_NAME, self::NAME);
    }

    public function isActive(FeatureFlagService $featureFlagService): bool
    {
        return $featureFlagService->isActive(TelemetryFeatureFlag::NAME);
    }
}
