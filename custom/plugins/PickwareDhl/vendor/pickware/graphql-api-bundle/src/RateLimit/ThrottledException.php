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

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by {@see TokenBucketRepository} when the bucket cannot cover
 * the requested cost. Carries the live {@see ThrottleStatus} so the
 * controller can emit a `THROTTLED` GraphQL error with `retryAfter` and
 * the matching `extensions.cost.throttleStatus` block.
 */
#[Exclude]
final class ThrottledException extends RuntimeException
{
    public function __construct(
        public readonly ThrottleStatus $status,
        public readonly int $requestedCost,
    ) {
        parent::__construct(sprintf(
            'GraphQL request throttled: requested %d points but only %.2f are currently available (restore rate %d points/s).',
            $requestedCost,
            $status->currentlyAvailable,
            $status->restoreRate,
        ));
    }
}
