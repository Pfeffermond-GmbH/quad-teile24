<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Version;

use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;

/**
 * Closed enumeration of every Pickware GraphQL API version that the codebase
 * is allowed to reference — past, present, and queued-up future cuts. Three
 * value shapes are recognised:
 *
 *  - `YYYY-MM` — a stable quarterly cut (e.g. `2026-10`). Frozen contract.
 *  - `YYYY-MM-unstable` — a dated beta snapshot (e.g. `2026-06-unstable`).
 *    Pinnable, but never has SLA guarantees.
 *  - `unstable` — the floating channel that tracks HEAD. Always considered
 *    newer than any dated version.
 *
 * This enum is the single source of truth for *every* version reference
 * inside exposures (`sinceVersion(...)`, `removedInVersion(...)`, field
 * maps, ...). The HTTP-routable subset is a separate concern owned by
 * {@see SupportedGraphQlApiVersion}
 * — already-removed and not-yet-released cases may exist here while not
 * being routable.
 *
 * Ordering rules used by the schema-version filter:
 *  - The floating `Unstable` channel is strictly greater than every dated
 *    version.
 *  - Dated versions compare primarily by year, then by month.
 *  - When two dated versions share the same year+month, the `-unstable`
 *    variant is treated as the newer of the two — it represents a beta
 *    snapshot taken while looking ahead to the next stable cut.
 */
enum GraphQlApiVersion: string
{
    case V202606Unstable = '2026-06-unstable';
    case V202610 = '2026-10';
    case Unstable = 'unstable';

    /**
     * Convenience wrapper around {@see from()} that yields the same
     * `\ValueError` on invalid input. Exists so call sites can document
     * intent (validation, not lookup) without an extra alias import.
     */
    public static function assertValid(string $raw): self
    {
        return self::from($raw);
    }

    public function isFloating(): bool
    {
        return $this === self::Unstable;
    }

    public function isUnstable(): bool
    {
        return str_ends_with($this->value, 'unstable');
    }

    /**
     * Calendar year of a dated case. Returns `null` for the floating
     * {@see Unstable} channel, which is not anchored to a date.
     */
    public function year(): ?int
    {
        if ($this->isFloating()) {
            return null;
        }

        return self::parseDated($this->value)[0];
    }

    /**
     * Calendar month of a dated case (1-12). Returns `null` for the
     * floating {@see Unstable} channel.
     */
    public function month(): ?int
    {
        if ($this->isFloating()) {
            return null;
        }

        return self::parseDated($this->value)[1];
    }

    public function compareTo(self $other): int
    {
        if ($this === $other) {
            return 0;
        }
        if ($this->isFloating()) {
            return 1;
        }
        if ($other->isFloating()) {
            return -1;
        }

        [$selfYear, $selfMonth, $selfUnstable] = self::parseDated($this->value);
        [$otherYear, $otherMonth, $otherUnstable] = self::parseDated($other->value);

        if ($selfYear !== $otherYear) {
            return $selfYear <=> $otherYear;
        }
        if ($selfMonth !== $otherMonth) {
            return $selfMonth <=> $otherMonth;
        }

        return ($selfUnstable ? 1 : 0) <=> ($otherUnstable ? 1 : 0);
    }

    public function isAtLeast(self $other): bool
    {
        return $this->compareTo($other) >= 0;
    }

    public function isBefore(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    /**
     * @return array{0: int, 1: int, 2: bool}
     */
    private static function parseDated(string $value): array
    {
        $unstable = str_ends_with($value, '-unstable');
        $base = $unstable ? mb_substr($value, 0, -mb_strlen('-unstable')) : $value;
        [$year, $month] = explode('-', $base);

        return [
            (int) $year,
            (int) $month,
            $unstable,
        ];
    }
}
