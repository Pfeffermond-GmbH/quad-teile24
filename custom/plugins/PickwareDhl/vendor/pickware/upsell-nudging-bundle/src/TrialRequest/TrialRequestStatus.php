<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UpsellNudgingBundle\TrialRequest;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class TrialRequestStatus
{
    /**
     * @param list<string> $pendingRequestFeatureNames
     */
    public function __construct(
        private bool $isTrialRequestAvailable,
        private bool $hasEndedHigherPlanTrial,
        private array $pendingRequestFeatureNames,
    ) {}

    public function isTrialRequestAvailable(): bool
    {
        return $this->isTrialRequestAvailable;
    }

    public function hasEndedHigherPlanTrial(): bool
    {
        return $this->hasEndedHigherPlanTrial;
    }

    /**
     * @return list<string>
     */
    public function getPendingRequestFeatureNames(): array
    {
        return $this->pendingRequestFeatureNames;
    }
}
