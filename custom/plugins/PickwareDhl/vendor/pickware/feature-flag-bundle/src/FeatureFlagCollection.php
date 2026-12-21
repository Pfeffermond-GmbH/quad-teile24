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

use ArrayIterator;
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Traversable;

/**
 * @implements IteratorAggregate<string, FeatureFlag>
 */
#[Exclude]
final class FeatureFlagCollection implements JsonSerializable, IteratorAggregate
{
    /** @var array<string, FeatureFlag> */
    private array $featureFlags = [];

    public function __construct(FeatureFlag ...$featureFlags)
    {
        $this->add(...$featureFlags);
    }

    /**
     * @return Traversable<string, FeatureFlag>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->featureFlags);
    }

    public function add(FeatureFlag ...$featureFlags): void
    {
        foreach ($featureFlags as $featureFlag) {
            if ($this->getByName($featureFlag->getName())) {
                throw new InvalidArgumentException(sprintf(
                    'Feature flag "%s" was already registered. It cannot be registered again.',
                    $featureFlag->getName(),
                ));
            }
            $this->featureFlags[$featureFlag->getName()] = $featureFlag;
        }
    }

    /**
     * @return FeatureFlag[]
     */
    public function getItems(): array
    {
        return array_values($this->featureFlags);
    }

    public function getByName(string $name): ?FeatureFlag
    {
        return $this->featureFlags[$name] ?? null;
    }

    /**
     * Returns a new collection of all feature flags that have the given tag.
     */
    public function getByTag(string $tag): self
    {
        return new self(...array_filter(
            $this->featureFlags,
            fn(FeatureFlag $featureFlag) => $featureFlag->hasTag($tag),
        ));
    }

    /**
     * Returns a map of tag => collection of feature flags that have that tag. Feature flags without tags are not
     * included. A feature flag with multiple tags will appear in multiple groups.
     *
     * @return array<string, self>
     */
    public function groupByTag(): array
    {
        $groups = [];
        foreach ($this->featureFlags as $featureFlag) {
            foreach ($featureFlag->getTags() as $tag) {
                $groups[$tag] ??= new self();
                $groups[$tag]->add($featureFlag);
            }
        }

        return $groups;
    }

    /**
     * Returns the unique list of all tags across all registered feature flags.
     *
     * @return list<string>
     */
    public function getAllTags(): array
    {
        $tags = [];
        foreach ($this->featureFlags as $featureFlag) {
            foreach ($featureFlag->getTags() as $tag) {
                $tags[$tag] = true;
            }
        }

        return array_keys($tags);
    }

    /**
     * @return array<string, bool>
     */
    public function jsonSerialize(): array
    {
        return array_map(fn(FeatureFlag $featureFlag) => $featureFlag->isActive(), $this->featureFlags);
    }

    public function __clone(): void
    {
        foreach ($this->featureFlags as &$value) {
            $value = clone $value;
        }
    }
}
