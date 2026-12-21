<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\PluginDependencies;

readonly class UnmetPluginRequirement
{
    public function __construct(
        private string $composerName,
        private string $constraint,
        private string $installedVersion,
    ) {}

    public function getComposerName(): string
    {
        return $this->composerName;
    }

    public function getConstraint(): string
    {
        return $this->constraint;
    }

    public function getInstalledVersion(): string
    {
        return $this->installedVersion;
    }
}
