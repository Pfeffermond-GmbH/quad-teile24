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

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Implement this interface to react to feature flag changes (e.g. triggered by a license lease refresh). The
 * implementing service must declare the feature flag(s) it reacts to via one or more #[HandlesFeatureFlagChange]
 * attributes.
 */
#[AutoconfigureTag('pickware_feature_flag.feature_flag_change_handler')]
interface FeatureFlagChangeHandler
{
    public function handleFeatureFlagChange(FeatureFlagChange $featureFlagChange): void;
}
