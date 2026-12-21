<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle;

/**
 * A feature that other packages may activate through a FeatureActivation. The owning package decides which of its own
 * feature flags make up the feature.
 */
interface ActivatableFeature
{
    public function activate(FeatureFlagCollection $featureFlags): void;
}
