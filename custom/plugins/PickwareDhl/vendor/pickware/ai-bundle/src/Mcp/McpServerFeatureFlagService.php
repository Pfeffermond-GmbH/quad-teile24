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
use Symfony\Bundle\FrameworkBundle\Routing\Attribute\AsRoutingConditionService;

#[AsRoutingConditionService(alias: 'pickware_ai.mcp_server_feature_flag_service')]
class McpServerFeatureFlagService
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    public function isMcpServerEnabled(): bool
    {
        return $this->featureFlagService->isActive(McpServerProductionFeatureFlag::NAME);
    }

    public function isOAuthAccessDisabledFor(?McpOAuthAccess $oauthAccess): bool
    {
        return $oauthAccess !== null
            && !$this->featureFlagService->isActive(McpOAuthAccessProductionFeatureFlag::NAME);
    }
}
