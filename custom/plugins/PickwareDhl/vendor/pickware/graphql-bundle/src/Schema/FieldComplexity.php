<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Arithmetic for the complexity callbacks of fields that saturates at {@see self::MAX} instead of overflowing into a
 * float, which the int-typed callbacks would reject with a `TypeError`.
 */
#[Exclude]
final class FieldComplexity
{
    /**
     * Cost of a field whose computed cost would exceed it. Far over every complexity limit, yet so far below
     * PHP_INT_MAX that the validation rule can add up the costs of many such fields without turning them into a float.
     */
    public const MAX = 1 << 40;

    public static function add(int $complexity, int $summand): int
    {
        return min($complexity + $summand, self::MAX);
    }

    /**
     * A factor below 1 counts as 1, so an argument the field rejects anyway cannot lower its cost.
     */
    public static function multiply(int $complexity, int $factor): int
    {
        $factor = max($factor, 1);

        return $complexity > intdiv(self::MAX, $factor) ? self::MAX : $complexity * $factor;
    }
}
