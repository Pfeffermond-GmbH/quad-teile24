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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class FeatureActivation
{
    /**
     * @param string|null $fallbackFeatureFlag The flag of the owning package that is enabled instead while an owning
     *     package release without the activatable feature may still be installed.
     */
    public function __construct(
        public readonly string $package,
        public readonly string $feature,
        public readonly ?string $fallbackFeatureFlag = null,
    ) {}
}
