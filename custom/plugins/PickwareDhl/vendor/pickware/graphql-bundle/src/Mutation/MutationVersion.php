<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation;

use Attribute;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\GraphqlBundle\Version\GraphQlApiVersionWindow;

/**
 * Declares the `[sinceVersion, removedInVersion)` API-version window
 * during which a `#[Mutation]` method is visible on the unified GraphQL
 * `Mutation` root type. Mirrors the equivalent metadata already
 * available on entities, scalar fields, and added scalar fields, but
 * lives on the mutation method itself because mutations are not part
 * of the version-filtered `SchemaBlueprint`.
 *
 * Resolution rules (handled by
 * {@see MutationFieldFactory::isVisibleForVersion()}):
 *
 * - `sinceVersion === null` means the mutation has existed since the
 *   beginning of time.
 * - `removedInVersion === null` means the mutation is still alive.
 * - The window is half-open: a version equal to `sinceVersion` is
 *   visible, a version equal to `removedInVersion` is **not**. This is
 *   the same window semantics enforced for entities and fields via
 *   {@see GraphQlApiVersionWindow}.
 * - Omitting the attribute entirely means the mutation is visible in
 *   every version, which preserves the pre-versioning behaviour for
 *   every existing controller.
 *
 * The attribute is purely declarative: it does not gate runtime
 * authorization, it only removes the mutation from the schema for
 * versions outside the window. A client pinned to a version where the
 * mutation is hidden gets a GraphQL "field not found" error from
 * webonyx, mirroring how a removed query field would behave.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class MutationVersion
{
    public function __construct(
        public ?GraphQlApiVersion $sinceVersion = null,
        public ?GraphQlApiVersion $removedInVersion = null,
    ) {}
}
