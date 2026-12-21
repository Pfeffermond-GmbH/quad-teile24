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

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;

class TelemetryFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-debug.prod.telemetry-collection';

    public function __construct()
    {
        parent::__construct(name: self::NAME, isActiveOnPremises: false);
    }
}
