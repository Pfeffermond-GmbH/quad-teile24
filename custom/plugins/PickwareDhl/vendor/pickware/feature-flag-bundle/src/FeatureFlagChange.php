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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class FeatureFlagChange
{
    /**
     * @param bool|null $previousState The state before the change, or null if no previous state was observed (the
     *     feature flag was not part of any previously known feature flag set).
     */
    public function __construct(
        private string $name,
        private ?bool $previousState,
        private bool $newState,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getPreviousState(): ?bool
    {
        return $this->previousState;
    }

    public function getNewState(): bool
    {
        return $this->newState;
    }

    public function wasActivated(): bool
    {
        return $this->previousState === false && $this->newState === true;
    }

    public function wasDeactivated(): bool
    {
        return $this->previousState === true && $this->newState === false;
    }
}
