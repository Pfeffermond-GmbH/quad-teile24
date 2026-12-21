<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\EmailTrigger;

use Pickware\AiBundle\Agent\AgentEmailTriggerDevFeatureFlag;
use Pickware\AiBundle\Agent\AgentEmailTriggerProductionFeatureFlag;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;

class AgentEmailTriggerFeatureFlagService
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    // Email triggers belong to agents, so they are only available while agents are, too.
    public function isAgentEmailTriggerFeatureActive(): bool
    {
        return $this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)
            && $this->featureFlagService->isActive(AgentEmailTriggerProductionFeatureFlag::NAME)
            && $this->featureFlagService->isActive(AgentEmailTriggerDevFeatureFlag::NAME);
    }
}
