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

use Pickware\FeatureFlagBundle\FeatureFlagNameValidator;
use Pickware\FeatureFlagBundle\FeatureFlagType;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class GatingFeatureFlag
{
    public function __construct(
        public string $name,
    ) {
        FeatureFlagNameValidator::validate($name, FeatureFlagType::Development);
    }

    /**
     * @param array{name: string} $state
     */
    public static function __set_state(array $state): self
    {
        return new self($state['name']);
    }

    public function equals(self $other): bool
    {
        return $this->name === $other->name;
    }
}
