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

/**
 * Closed enumeration of every {@see GraphQlApiVersion} the HTTP transport
 * layer accepts at `/api/graphql/{version}`.
 *
 * This enum is the **source of truth for routability**. The schema build
 * pipeline in `graphql-bundle` does not consult this enum — it can build
 * any `GraphQlApiVersion` — but only enum values are reachable from the
 * outside world.
 *
 * Lifecycle policy:
 *  - The floating `unstable` channel always exists once stable cuts begin;
 *    while we are still pre-stable it is the only addressable beta surface
 *    alongside the dated `-unstable` snapshot.
 *  - Dated stable versions follow Shopify's strict quarterly grid
 *    (Jan/Apr/Jul/Oct) and are added by the cut-version agent skill.
 *  - Dated `-unstable` betas are dropped 3 months after the matching
 *    stable cut supersedes them (handled by the cut-version skill).
 *  - Removed entries delete both the enum case and the matching SDL
 *    artifact (no archival); clients hitting a removed version receive
 *    a `400 Bad Request` listing the currently supported versions.
 *
 * Current shape: the dated beta snapshot `2026-06-unstable` and the
 * floating `unstable` channel, the only version that serves elements gated
 * by a development feature flag.
 */
enum SupportedGraphQlApiVersion: string
{
    case V202606Unstable = '2026-06-unstable';
    case Unstable = 'unstable';

    public function toGraphQlApiVersion(): GraphQlApiVersion
    {
        return GraphQlApiVersion::from($this->value);
    }

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        return self::cases();
    }

    /**
     * @return list<string>
     */
    public static function allAsStrings(): array
    {
        return array_map(static fn(self $version): string => $version->value, self::cases());
    }

    public static function tryFromString(string $raw): ?self
    {
        return self::tryFrom($raw);
    }

    // Never the floating channel and a beta only while no stable cut exists: an update must not change a pinned schema.
    public static function newestCut(): self
    {
        $datedVersions = array_values(array_filter(
            self::cases(),
            static fn(self $version): bool => !$version->toGraphQlApiVersion()->isFloating(),
        ));
        $stableVersions = array_values(array_filter(
            $datedVersions,
            static fn(self $version): bool => !$version->toGraphQlApiVersion()->isUnstable(),
        ));
        $candidates = $stableVersions !== [] ? $stableVersions : $datedVersions;
        usort(
            $candidates,
            static fn(self $a, self $b): int => $b->toGraphQlApiVersion()->compareTo($a->toGraphQlApiVersion()),
        );

        return $candidates[0];
    }
}
