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
 * Rollout feature flags exist to gradually roll a feature out to installations, typically driven by a staggered
 * rollout that is controlled externally (e.g. by the Pickware Cloud).
 *
 * They are technically motivated like development feature flags, but unlike those they must persist permanently
 * because installations keep querying them long after the rollout finished. They are resolved via the license
 * endpoint, just like production feature flags.
 *
 * In contrast to a development feature flag, a rollout feature flag can be switched in both directions (on->off and
 * off->on), because a rollout can be rolled back. Your code therefore has to be developed in a way such that it can
 * handle the feature being enabled or disabled at any time.
 *
 * A development feature flag must not be converted into a rollout feature flag without changing the name of the
 * feature flag. This is necessary to ensure that the feature flag is not accidentally enabled in production when a
 * plugin is installed in a version where the feature was not yet ready.
 */
#[Exclude]
class RolloutFeatureFlag extends FeatureFlag
{
    /**
     * @param string $name The name of the feature flag. The name must contain ".rollout.".
     * @param bool $isActiveOnPremises Whether the feature is active on premises or has to be enabled by the rollout.
     * @param list<string> $tags Tags can be used to dynamically group feature flags (e.g. by domain or team).
     * @param bool $isDeactivatableByFeaturePlan Whether the feature plans of the license may deactivate the feature
     *     flag. Feature plans may activate it either way.
     */
    public function __construct(
        string $name,
        bool $isActiveOnPremises = false,
        array $tags = [],
        bool $isDeactivatableByFeaturePlan = true,
    ) {
        FeatureFlagNameValidator::validate($name, FeatureFlagType::Rollout);

        parent::__construct(
            name: $name,
            isActive: $isActiveOnPremises,
            type: FeatureFlagType::Rollout,
            tags: $tags,
            isDeactivatableByFeaturePlan: $isDeactivatableByFeaturePlan,
        );
    }
}
