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

/**
 * Important: this guard was specific for the Multi-Location/Fulfillment Taskforce! If it should be used for other
 * features, create a new ShadowReleaseGuard / abstract it.
 *
 * The guard used to catch and log failures of the guarded callback (with a savepoint rollback). For how it worked and
 * how its usages were removed, see https://github.com/pickware/shopware-plugins/pull/14910.
 *
 * @deprecated No longer swallows failures, the callback runs unguarded. Kept for released plugin versions that still
 *     call it. Will be removed in 4.0.0.
 */
class ShadowReleaseGuard
{
    /**
     * @param callable(): void $callback
     * @param array<string, mixed> $context
     */
    public function run(string $featureIdentifier, string $operation, callable $callback, array $context = []): bool
    {
        $callback();

        return true;
    }
}
