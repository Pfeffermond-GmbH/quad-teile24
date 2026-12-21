<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

use Pickware\GraphqlBundle\Cache\SchemaBlueprint;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Declarative to-many Relay Connection field contributed by an
 * {@see EntityExposure} or {@see EntityExposureExtension} that is NOT
 * backed by a DAL association. The connection-analogue of
 * {@see AddedScalarField}: the schema-shape half (`graphqlName`,
 * `targetEntityName`) is materialised into the {@see SchemaBlueprint},
 * while the runtime half (`resolver`) stays on the declaring service and
 * is looked up by the schema builder when the webonyx schema is built.
 *
 * `targetEntityName` is the DAL entity name (e.g. `order`) of the type
 * the connection points at; that type must itself be exposed by an
 * {@see EntityExposure} or the field is silently skipped at build time
 * (mirroring how DAL associations to unexposed targets are dropped).
 *
 * `eagerLoad` lets the declaration preload associations on the *parent*
 * entity so the resolver can read them without a per-row query; entries
 * are unioned into the owning entity's eager-load set, exactly like
 * {@see AddedScalarField::$eagerLoad}.
 */
#[Exclude]
final class AddedConnectionField
{
    /**
     * @param list<string> $eagerLoad DAL association property names this
     *        field's resolver requires preloaded on the parent entity.
     */
    public function __construct(
        public readonly string $graphqlName,
        public readonly string $targetEntityName,
        public readonly AddedConnectionFieldResolver $resolver,
        public readonly array $eagerLoad = [],
    ) {}
}
