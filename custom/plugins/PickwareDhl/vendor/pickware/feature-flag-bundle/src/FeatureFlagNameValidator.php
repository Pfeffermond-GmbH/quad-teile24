<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class FeatureFlagNameValidator
{
    private const INFIXES = [
        '.dev.',
        '.prod.',
        '.feature.',
        '.ops.',
        '.rollout.',
    ];

    public static function validate(string $name, FeatureFlagType $type): void
    {
        $allowedInfixes = match ($type) {
            FeatureFlagType::Development => ['.dev.'],
            FeatureFlagType::Production => [
                '.prod.',
                '.feature.',
            ],
            FeatureFlagType::Operations => ['.ops.'],
            FeatureFlagType::Rollout => ['.rollout.'],
        };
        if (!self::containsAny($name, $allowedInfixes)) {
            throw new InvalidArgumentException(sprintf(
                'The name of %s feature flag must contain "%s".',
                self::typeWithArticle($type),
                $allowedInfixes[0],
            ));
        }

        $disallowedInfixes = array_values(array_diff(self::INFIXES, $allowedInfixes));
        if (self::containsAny($name, $disallowedInfixes)) {
            throw new InvalidArgumentException(sprintf(
                'The name of %s feature flag must not contain %s.',
                self::typeWithArticle($type),
                self::formatList($disallowedInfixes),
            ));
        }
    }

    /**
     * @param list<string> $infixes
     */
    private static function containsAny(string $name, array $infixes): bool
    {
        foreach ($infixes as $infix) {
            if (str_contains($name, $infix)) {
                return true;
            }
        }

        return false;
    }

    private static function typeWithArticle(FeatureFlagType $type): string
    {
        return match ($type) {
            FeatureFlagType::Operations => 'an operations',
            default => sprintf('a %s', $type->value),
        };
    }

    /**
     * @param non-empty-list<string> $values
     */
    private static function formatList(array $values): string
    {
        $quotedValues = array_map(fn(string $value) => sprintf('"%s"', $value), $values);
        $lastValue = array_pop($quotedValues);
        if ($quotedValues === []) {
            return $lastValue;
        }

        return sprintf('%s or %s', implode(', ', $quotedValues), $lastValue);
    }
}
