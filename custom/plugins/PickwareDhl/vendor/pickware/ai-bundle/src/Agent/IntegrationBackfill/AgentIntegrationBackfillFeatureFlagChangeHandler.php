<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\IntegrationBackfill;

use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagChange;
use Pickware\FeatureFlagBundle\FeatureFlagChangeHandler;
use Pickware\FeatureFlagBundle\HandlesFeatureFlagChange;

/**
 * Only enqueues the backfill's messages: this runs inside the license-lease refresh, which must not do the backfill's work.
 */
#[HandlesFeatureFlagChange(AgentsProductionFeatureFlag::NAME)]
class AgentIntegrationBackfillFeatureFlagChangeHandler implements FeatureFlagChangeHandler
{
    public function __construct(
        private readonly AgentIntegrationBackfillService $backfillService,
    ) {}

    public function handleFeatureFlagChange(FeatureFlagChange $featureFlagChange): void
    {
        if (!$featureFlagChange->wasActivated()) {
            return;
        }

        $this->backfillService->startBackfill();
    }
}
