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

use DateTimeImmutable;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class SubmittedTrialRequests
{
    public const CONFIG_KEY = 'PickwareUpsellNudgingBundle.config.submittedTrialRequests';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
    ) {}

    public function record(string $featureName, DateTimeImmutable $submittedAt): void
    {
        $this->systemConfigService->set(self::CONFIG_KEY, [
            ...$this->readSubmittedAtByFeatureName(),
            $featureName => $submittedAt->format(DATE_ATOM),
        ]);
    }

    /**
     * @return array<string, DateTimeImmutable>
     */
    public function getSubmittedAtByFeatureName(): array
    {
        return array_map(
            static fn(string $submittedAt) => new DateTimeImmutable($submittedAt),
            $this->readSubmittedAtByFeatureName(),
        );
    }

    /**
     * @return array<string, string>
     */
    private function readSubmittedAtByFeatureName(): array
    {
        $submittedAtByFeatureName = $this->systemConfigService->get(self::CONFIG_KEY);

        return is_array($submittedAtByFeatureName) ? $submittedAtByFeatureName : [];
    }
}
