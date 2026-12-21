<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\FeatureFlag;

use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class FeatureFlagGates
{
    private const ALL_GATES_OPEN_CACHE_KEY = '*';

    /**
     * @param array<string, true>|null $activeFlagNames Null opens every gate
     */
    private function __construct(
        private ?array $activeFlagNames,
    ) {}

    public static function allOpen(): self
    {
        return new self(null);
    }

    /**
     * @param list<string> $activeFlagNames
     */
    public static function openFor(array $activeFlagNames): self
    {
        $activeFlagNamesAsKeys = array_fill_keys($activeFlagNames, true);
        ksort($activeFlagNamesAsKeys, SORT_STRING);

        return new self($activeFlagNamesAsKeys);
    }

    // A gated element never reaches a dated version, so their committed SDL never depends on a flag's state.
    public function admits(?GatingFeatureFlag $featureFlag, GraphQlApiVersion $version): bool
    {
        if ($featureFlag === null) {
            return true;
        }
        if (!$version->isFloating()) {
            return false;
        }

        return $this->activeFlagNames === null || isset($this->activeFlagNames[$featureFlag->name]);
    }

    public function cacheKey(): string
    {
        if ($this->activeFlagNames === null) {
            return self::ALL_GATES_OPEN_CACHE_KEY;
        }

        return implode(',', array_keys($this->activeFlagNames));
    }
}
