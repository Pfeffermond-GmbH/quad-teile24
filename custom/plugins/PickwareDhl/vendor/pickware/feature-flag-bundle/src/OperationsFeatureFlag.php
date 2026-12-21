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

/**
 * Operations feature flags control behavior dynamically based on operational state supplied by an external service.
 *
 * They are permanent and can be switched in both directions at any time.
 */
#[Exclude]
class OperationsFeatureFlag extends FeatureFlag
{
    /**
     * @param string $name The name of the feature flag. The name must contain ".ops.".
     * @param list<string> $tags Tags can be used to dynamically group feature flags (e.g. by domain or team).
     * @param bool $isDeactivatableByFeaturePlan Whether the feature plans of the license may deactivate the feature
     *     flag. Feature plans may activate it either way.
     */
    public function __construct(string $name, array $tags = [], bool $isDeactivatableByFeaturePlan = true)
    {
        FeatureFlagNameValidator::validate($name, FeatureFlagType::Operations);

        parent::__construct(
            name: $name,
            isActive: false,
            type: FeatureFlagType::Operations,
            tags: $tags,
            isDeactivatableByFeaturePlan: $isDeactivatableByFeaturePlan,
        );
    }
}
