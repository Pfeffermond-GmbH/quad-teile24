<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Storefront;

use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Symfony\Component\HttpFoundation\RequestStack;

class DhlApiProxyRateLimiter
{
    public const LOCATION_FINDER = 'pickware_dhl_location_finder';
    public const PREFERRED_DELIVERY = 'pickware_dhl_preferred_delivery';

    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @throws RateLimitExceededException
     */
    public function ensureAccepted(string $limiterName, string $salesChannelId): void
    {
        $this->rateLimiter->ensureAccepted(
            $limiterName,
            sprintf('%s-%s', $this->requestStack->getMainRequest()?->getClientIp(), $salesChannelId),
        );
    }
}
