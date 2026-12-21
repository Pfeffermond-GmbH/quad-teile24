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

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class FeatureFlag implements JsonSerializable
{
    private readonly FeatureFlagType $type;

    /** @var list<string> */
    private readonly array $tags;

    /**
     * @deprecated This constructor should not be used anymore. Use one of the feature flag type classes instead.
     * Initializing this class directly will throw an error in 4.0.0.
     *
     * @param list<string> $tags Tags can be used to dynamically group feature flags (e.g. by domain or team).
     * @param bool $isDeactivatableByFeaturePlan Whether the feature plans of the license may deactivate the feature
     *     flag. Feature plans may activate it either way.
     */
    public function __construct(
        private readonly string $name,
        private bool $isActive,
        ?FeatureFlagType $type = null,
        array $tags = [],
        private readonly bool $isDeactivatableByFeaturePlan = true,
    ) {
        if ($this::class === self::class) {
            trigger_error(
                'The FeatureFlag class should not be used directly anymore. Use one of the feature flag type classes instead.',
                E_USER_DEPRECATED,
            );
        }

        if (!$type) {
            trigger_error('The type of a feature flag will be required explicitly in 3.0.0.', E_USER_DEPRECATED);
            $type = FeatureFlagType::Production;
        }
        $this->type = $type;
        $this->tags = array_values(array_unique($tags));
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function enable(): void
    {
        $this->isActive = true;
    }

    public function disable(): void
    {
        $this->isActive = false;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function getType(): FeatureFlagType
    {
        return $this->type;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function isDeactivatableByFeaturePlan(): bool
    {
        return $this->isDeactivatableByFeaturePlan;
    }

    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags, true);
    }

    /**
     * @return array{
     *     name: string,
     *     isActive: bool,
     *     type: FeatureFlagType,
     *     tags: list<string>,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'isActive' => $this->isActive,
            'type' => $this->type,
            'tags' => $this->tags,
        ];
    }
}
