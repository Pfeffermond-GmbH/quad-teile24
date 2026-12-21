<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DebugBundle\Telemetry;

use Pickware\DebugBundle\FeatureFlag\TelemetryFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Psr\EventDispatcher\EventDispatcherInterface;

class TelemetryCollector
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    // Gate the dispatch on the feature flag so subscribers don't fire — and consumers don't pay
    // the dispatch cost — when telemetry is disabled for the shop.
    public function collect(): void
    {
        if (!$this->featureFlagService->isActive(TelemetryFeatureFlag::NAME)) {
            return;
        }

        $this->eventDispatcher->dispatch(new CollectTelemetryEvent());
    }
}
