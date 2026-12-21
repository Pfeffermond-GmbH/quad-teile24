<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Version;

use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Symfony\Component\Clock\ClockInterface;

/**
 * Computes the deprecation/sunset HTTP response headers for a request
 * against a Pickware GraphQL API version that is in the last
 * {@see DeprecationWindow::SUNSET_HEADER_THRESHOLD_MONTHS} months of
 * its lifetime.
 *
 * Emits:
 *  - `Sunset` (RFC 8594) — HTTP-date at which the version stops being
 *    routable.
 *  - `X-Pickware-Api-Deprecation-Date` — ISO-8601 date the version was
 *    deprecated (sunset minus the threshold).
 *
 * Returns an empty array (i.e. "no headers") for the floating
 * `unstable` channel and for any version still outside the sunset
 * window.
 */
final class SunsetHeaderResolver
{
    public function __construct(
        private readonly DeprecationWindow $deprecationWindow,
        private readonly ClockInterface $clock,
    ) {}

    /**
     * @return array<string, string>
     */
    public function resolve(GraphQlApiVersion $version): array
    {
        if (!$this->deprecationWindow->isInSunsetWindow($version, $this->clock->now())) {
            return [];
        }

        $sunsetDate = $this->deprecationWindow->sunsetDate($version);
        // Guarded by `isInSunsetWindow()` above, but PHPStan needs the explicit narrowing.
        if ($sunsetDate === null) {
            return [];
        }

        $deprecationDate = $sunsetDate->modify(sprintf(
            '-%d months',
            DeprecationWindow::SUNSET_HEADER_THRESHOLD_MONTHS,
        ));

        return [
            'Sunset' => $sunsetDate->format(DATE_RFC7231),
            'X-Pickware-Api-Deprecation-Date' => $deprecationDate->format('Y-m-d'),
        ];
    }
}
