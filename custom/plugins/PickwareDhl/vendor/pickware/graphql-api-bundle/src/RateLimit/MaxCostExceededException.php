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
 * Thrown by {@see TokenBucketRepository} when the requested cost
 * exceeds the configured bucket size, i.e. when the query could never
 * fit the bucket even if the tenant waited indefinitely for it to
 * refill.
 *
 * Distinct from {@see ThrottledException} so the controller can return
 * a `MAX_COST_EXCEEDED` GraphQL error without a `retryAfter` hint, and
 * so retry loops are told to stop instead of backing off forever.
 */
#[Exclude]
final class MaxCostExceededException extends RuntimeException
{
    public readonly ThrottleStatus $status;

    public function __construct(
        public readonly int $requestedCost,
        public readonly int $maximumAvailable,
        ?ThrottleStatus $status = null,
    ) {
        $this->status = $status ?? new ThrottleStatus(
            maximumAvailable: $maximumAvailable,
            currentlyAvailable: (float) $maximumAvailable,
            restoreRate: 0,
        );

        parent::__construct(sprintf(
            'GraphQL request cost %d exceeds the maximum bucket size %d.',
            $requestedCost,
            $maximumAvailable,
        ));
    }
}
