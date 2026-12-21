<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\RateLimit;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Snapshot of the rate-limit bucket as observed during a single request.
 *
 * Returned by {@see TokenBucketRepository} on both successful charges
 * and throttled rejections so the controller can surface the same
 * `extensions.cost.throttleStatus` block regardless of outcome.
 */
#[Exclude]
final readonly class ThrottleStatus
{
    public function __construct(
        public int $maximumAvailable,
        public float $currentlyAvailable,
        public int $restoreRate,
    ) {}
}
