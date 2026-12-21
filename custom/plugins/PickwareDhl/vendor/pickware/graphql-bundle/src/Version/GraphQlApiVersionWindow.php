<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Version;

use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Shared `[sinceVersion, removedInVersion)` visibility helper used by
 * every schema component that declares per-version availability —
 * `EntityBlueprint`, `FieldBlueprint`, `AddedScalarField`, and (since
 * version-aware mutations were added) the `#[MutationVersion]`
 * attribute consumed by {@see MutationFieldFactory}.
 *
 * Window semantics:
 *
 * - `sinceVersion === null` means the element has existed since the
 *   beginning of time.
 * - `removedInVersion === null` means the element is still alive.
 * - The window is half-open: a version equal to `sinceVersion` is
 *   visible, a version equal to `removedInVersion` is **not**.
 */
#[Exclude]
final class GraphQlApiVersionWindow
{
    public static function contains(
        GraphQlApiVersion $version,
        ?GraphQlApiVersion $sinceVersion,
        ?GraphQlApiVersion $removedInVersion,
    ): bool {
        if ($sinceVersion !== null && $version->isBefore($sinceVersion)) {
            return false;
        }
        if ($removedInVersion !== null && $version->isAtLeast($removedInVersion)) {
            return false;
        }

        return true;
    }
}
