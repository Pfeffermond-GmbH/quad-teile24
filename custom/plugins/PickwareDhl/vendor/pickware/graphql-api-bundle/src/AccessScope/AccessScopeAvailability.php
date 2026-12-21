<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\AccessScope;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistry;
use Pickware\GraphqlBundle\FeatureFlag\GatedByDevelopmentFeatureFlag;
use ReflectionClass;

/**
 * Decides whether merchants can see and newly assign an access scope. A scope gated by a development feature flag
 * with {@see GatedByDevelopmentFeatureFlag} belongs to an unreleased feature and stays out of the token management
 * while its flag is inactive.
 */
class AccessScopeAvailability
{
    public function __construct(
        private readonly GraphQLAccessScopeRegistry $registry,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    public function isAvailable(string $technicalName): bool
    {
        $scope = $this->registry->byTechnicalName($technicalName);
        if ($scope === null) {
            return true;
        }
        $featureFlag = GatedByDevelopmentFeatureFlag::findFeatureFlagOn(new ReflectionClass($scope));

        return $featureFlag === null || $this->featureFlagService->isActive($featureFlag->name);
    }
}
