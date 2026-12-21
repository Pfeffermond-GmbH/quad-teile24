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

use DateTimeImmutable;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;

/**
 * Encapsulates the Pickware GraphQL API deprecation lifecycle:
 *
 *  - Stable cuts (`YYYY-MM`) live 12 months from their release date.
 *  - Dated `-unstable` betas live until the matching stable is 3 months
 *    old (i.e. the "3-month grace" after the stable supersedes them).
 *  - The floating `unstable` channel never deprecates.
 *
 * Sunset-header semantics (RFC 8594): the `Sunset` header MAY be set at
 * any point during a deprecated lifetime, but Pickware only surfaces it
 * during the final 3 months of the window so clients still have time to
 * migrate without seeing constant "this is going away" noise during
 * normal operation.
 *
 * Release-date rule: every dated version is treated as released on the
 * first day of its named month, UTC. That matches Shopify's quarterly
 * grid (Jan/Apr/Jul/Oct).
 */
final class DeprecationWindow
{
    public const STABLE_WINDOW_MONTHS = 12;
    public const UNSTABLE_GRACE_MONTHS = 3;
    public const SUNSET_HEADER_THRESHOLD_MONTHS = 3;

    /**
     * Release date of a dated version. Returns `null` for the floating
     * unstable channel (which has no release date and never deprecates).
     */
    public function releaseDate(GraphQlApiVersion $version): ?DateTimeImmutable
    {
        $year = $version->year();
        $month = $version->month();
        if ($year === null || $month === null) {
            return null;
        }

        return $this->firstOfMonth($year, $month);
    }

    /**
     * Date on which the version stops being routable. Returns `null` for
     * the floating unstable channel.
     *
     * - `YYYY-MM` (stable): release + 12 months.
     * - `YYYY-MM-unstable` (dated beta): matching stable release + 3
     *   months grace. Matching stable = first stable on the quarterly
     *   grid (Jan/Apr/Jul/Oct) that is strictly greater than the
     *   dated-unstable's `YYYY-MM`.
     */
    public function sunsetDate(GraphQlApiVersion $version): ?DateTimeImmutable
    {
        $year = $version->year();
        $month = $version->month();
        if ($year === null || $month === null) {
            return null;
        }

        if (!$version->isUnstable()) {
            return $this->firstOfMonth($year, $month)
                ->modify(sprintf('+%d months', self::STABLE_WINDOW_MONTHS));
        }

        $matchingStable = $this->nextQuarterlyStableAfter($year, $month);

        return $matchingStable->modify(sprintf('+%d months', self::UNSTABLE_GRACE_MONTHS));
    }

    /**
     * True when `$timestamp` is within the final
     * {@see SUNSET_HEADER_THRESHOLD_MONTHS} months of the version's
     * sunset window — the point at which response sunset headers start
     * appearing.
     */
    public function isInSunsetWindow(GraphQlApiVersion $version, DateTimeImmutable $timestamp): bool
    {
        $sunset = $this->sunsetDate($version);
        if ($sunset === null) {
            return false;
        }
        if ($timestamp >= $sunset) {
            return false;
        }
        $thresholdStart = $sunset->modify(sprintf('-%d months', self::SUNSET_HEADER_THRESHOLD_MONTHS));

        return $timestamp >= $thresholdStart;
    }

    private function firstOfMonth(int $year, int $month): DateTimeImmutable
    {
        return new DateTimeImmutable(sprintf('%04d-%02d-01T00:00:00+00:00', $year, $month));
    }

    /**
     * Returns the first day of the next quarterly stable month
     * (Jan/Apr/Jul/Oct) that is strictly later than `($year, $month)`.
     */
    private function nextQuarterlyStableAfter(int $year, int $month): DateTimeImmutable
    {
        $quarterlyMonths = [
            1,
            4,
            7,
            10,
        ];
        foreach ($quarterlyMonths as $candidate) {
            if ($candidate > $month) {
                return $this->firstOfMonth($year, $candidate);
            }
        }

        return $this->firstOfMonth($year + 1, 1);
    }
}
