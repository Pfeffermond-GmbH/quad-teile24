<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\MoneyBundle;

use InvalidArgumentException;

// amountInCurrency = amountInDefaultCurrency × factor
final class DefaultCurrencyConversion
{
    private function __construct() {}

    public static function toDefaultCurrency(float $amount, float $factor): float
    {
        self::assertFactorIsPositive($factor);

        return $amount / $factor;
    }

    public static function fromDefaultCurrency(float $amount, float $factor): float
    {
        self::assertFactorIsPositive($factor);

        return $amount * $factor;
    }

    public static function betweenCurrencies(float $amount, float $sourceFactor, float $targetFactor): float
    {
        return self::fromDefaultCurrency(self::toDefaultCurrency($amount, $sourceFactor), $targetFactor);
    }

    // Phrased as the accepting comparison: the OPcache optimizer folds "!($factor > 0)" and "$factor <= 0" alike into
    // a comparison that is false for NAN.
    public static function isUsableFactor(?float $factor): bool
    {
        return $factor !== null && $factor > 0;
    }

    private static function assertFactorIsPositive(float $factor): void
    {
        if (self::isUsableFactor($factor)) {
            return;
        }

        throw new InvalidArgumentException(sprintf('Currency factor must be greater than 0, got "%s".', $factor));
    }
}
