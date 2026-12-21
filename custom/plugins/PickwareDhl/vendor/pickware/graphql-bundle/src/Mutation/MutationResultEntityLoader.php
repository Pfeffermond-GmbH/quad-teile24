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

use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\ShopwareCoreGraphqlBundle\StateMachine\GraphQl\StateMachineStateField;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * Re-fetches the entity returned by a mutation so the associations,
 * synthetic scalar fields, and other paths the client included in the
 * mutation's selection set are populated by the same mechanism that
 * the read side uses.
 *
 * Without this, an entity coming back from a mutation would only carry
 * the fields the controller method's `getByPrimaryKey()` (or equivalent)
 * loaded — typically just the DAL columns — and any nested
 * `lineItems { ... }`, `tags { ... }`, etc. selection would resolve to
 * an empty connection because the `AssociationFieldMapper` resolver
 * does `$entity->get($propertyName)` on the parent and trusts that the
 * caller's `Criteria` has eager-loaded the path. Additionally, any
 * exposure-declared synthetic scalar field (e.g. the state-machine
 * technical name surfaced through
 * {@see StateMachineStateField})
 * needs its blueprint-declared eager-load associations preloaded or it
 * silently returns its fallback value.
 *
 * Both concerns are handled by delegating to the shared
 * {@see EntityQueryExecutor::fetchOneByPrimaryKey()} — the same entry
 * point used by the typed `<entity>(id:)` query resolver and the
 * `parent` association resolver. This guarantees the mutation reload
 * cannot diverge from the query path: every fetch goes through the
 * one place that merges blueprint defaults *and* selection-aware
 * associations into the `Criteria`.
 *
 * If the returned entity's class is not exposed (no blueprint
 * registered for it), the loader returns the entity unchanged — the
 * controller's own load is the best we have, and there is no schema
 * knowledge to apply.
 */
class MutationResultEntityLoader
{
    public function __construct(
        private readonly EntityBlueprintRegistry $entityBlueprintRegistry,
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly EntityQueryExecutor $entityQueryExecutor,
    ) {}

    /**
     * Returns the reloaded entity (same logical row, freshly hydrated)
     * or the original entity unchanged when no blueprint is registered
     * for its class, or when the reload query returns no row (which
     * can only happen if the row was deleted between the controller
     * call and this reload — a corner case where we surface the
     * controller's snapshot rather than a `null` to the client).
     */
    public function reload(Entity $entity, ResolveInfo $resolveInfo, Context $context): Entity
    {
        $blueprint = $this->entityBlueprintRegistry->forEntityClass($entity::class);
        if ($blueprint === null) {
            return $entity;
        }
        $definition = $this->definitionInstanceRegistry->get($blueprint->definitionClass);

        $reloaded = $this->entityQueryExecutor->fetchOneByPrimaryKey(
            $blueprint,
            $definition,
            $entity->getUniqueIdentifier(),
            $resolveInfo,
            $context,
        );

        return $reloaded ?? $entity;
    }
}
