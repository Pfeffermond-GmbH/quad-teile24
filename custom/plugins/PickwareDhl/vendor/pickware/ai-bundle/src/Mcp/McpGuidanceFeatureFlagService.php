<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use ReflectionClass;

class McpGuidanceFeatureFlagService
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    public function isGuidanceProviderEnabled(McpGuidanceProviderInterface $guidanceProvider): bool
    {
        $attributes = (new ReflectionClass($guidanceProvider))->getAttributes(McpGuidanceFeatureFlags::class);
        if ($attributes === []) {
            return true;
        }

        /** @var McpGuidanceFeatureFlags $requiredFeatureFlags */
        $requiredFeatureFlags = $attributes[0]->newInstance();

        foreach ($requiredFeatureFlags->allOf as $featureFlagName) {
            if (!$this->featureFlagService->isActive($featureFlagName)) {
                return false;
            }
        }

        return true;
    }
}
