<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Execution;

use GraphQL\Type\Definition\ResolveInfo;
use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\SchemaBlueprintCompiler;
use Pickware\GraphqlBundle\Exposure\AddedScalarField;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\ReadCriteriaFilterRegistry;
use Pickware\GraphqlBundle\Mutation\MutationResultEntityLoader;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\GraphqlBundle\Schema\InvalidGlobalIdException;
use Pickware\GraphqlBundle\Schema\ResolveInfoToCriteria;
use Pickware\GraphqlBundle\Schema\Resolver\NodeFetcher;
use Pickware\GraphqlBundle\Schema\Resolver\ParentAssociationResolver;
use Pickware\GraphqlBundle\Schema\Resolver\SingleEntityResolver;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Single entry-point for the GraphQL runtime to fetch a DAL entity by
 * its single-column primary key.
 *
 * Owns the full eager-load recipe so every caller — typed
 * `<entity>(id:)` query resolver, Relay `node(id:)` refetch fetcher,
 * `parent` association resolver, and post-mutation reload — applies
 * exactly the same association set:
 *
 *  - the blueprint's compile-time eager-load defaults (the unioned
 *    {@see EntityExposure::eagerLoadAssociations()}
 *    + every {@see AddedScalarField::$eagerLoad}
 *    contribution), and
 *  - the request-level selection set translated through
 *    {@see ResolveInfoToCriteria} when the caller has a `ResolveInfo`
 *    on hand (callers that do not — currently only the Relay refetch
 *    path, where webonyx resolves inline-fragment-per-type selections
 *    *after* the fetch — pass `null` and rely on the blueprint
 *    defaults alone).
 *
 * Centralising the recipe here prevents the bug class where a new
 * synthetic scalar field (state-machine technical name, derived
 * aggregate, …) silently breaks on one fetch path because that path
 * forgot to merge the blueprint's eager-load defaults — the symptom
 * the original {@see MutationResultEntityLoader}
 * exhibited before this consolidation.
 *
 * Callers:
 *
 *  - {@see SingleEntityResolver} (`<entity>(id: …)` and the synthetic
 *    typed root field) → {@see fetchOneByGlobalId()}.
 *  - {@see NodeFetcher} ({@see SchemaBuilder} wires this for every
 *    `node(id: …)` exposure) → {@see fetchOneByPrimaryKey()} with
 *    `$resolveInfo = null` because no inner selection is available
 *    yet.
 *  - {@see ParentAssociationResolver} (`Product.parent` etc.) →
 *    {@see fetchOneByPrimaryKey()} threaded with the inner selection's
 *    `ResolveInfo`.
 *  - {@see MutationResultEntityLoader} (every mutation that returns an
 *    `Entity`) → {@see fetchOneByPrimaryKey()} with the mutation
 *    selection's `ResolveInfo`.
 *
 * Every fetch also applies the owning exposure's
 * {@see EntityExposure::readCriteriaFilters()}, so an
 * id guessed by a caller who may not see that row resolves to
 * `null` on all four paths above.
 *
 * Every fetch reads with DAL inheritance enabled so a variant reports
 * the values it actually sells under — see "Read prices" in the bundle
 * README.
 *
 * Composite-key entities are blocked at compile time — see
 * {@see SchemaBlueprintCompiler::assertSinglePrimaryKey()} — so the
 * single-column `Criteria::setIds([...])` shape is always valid.
 */
final readonly class EntityQueryExecutor
{
    public function __construct(
        private EntityManager $entityManager,
        private ResolveInfoToCriteria $resolveInfoToCriteria,
        private ReadCriteriaFilterRegistry $readCriteriaFilterRegistry,
    ) {}

    /**
     * Fetches one entity by its single-column DAL primary key, applying
     * the blueprint's eager-load defaults and (when a `ResolveInfo` is
     * supplied) the request-level selection set. Returns `null` when
     * the row does not exist or is invisible to the caller's context.
     *
     * @param EntityDefinition<Entity> $definition
     */
    public function fetchOneByPrimaryKey(
        EntityBlueprint $blueprint,
        EntityDefinition $definition,
        string $primaryKey,
        ?ResolveInfo $resolveInfo,
        Context $context,
    ): ?Entity {
        $criteria = $this->createCriteria($blueprint, $definition, [$primaryKey], $resolveInfo, $context);

        return $context->enableInheritance(
            fn(Context $context): ?Entity => $this->entityManager->findOneBy($blueprint->definitionClass, $criteria, $context),
        );
    }

    /**
     * Fetches the entities with the given single-column DAL primary keys in one query, with the same recipe as
     * {@see fetchOneByPrimaryKey()}. A key whose row does not exist or is invisible to the caller is missing from the
     * result.
     *
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $primaryKeys
     * @return array<string, Entity> the entities by their primary key
     */
    public function fetchManyByPrimaryKeys(
        EntityBlueprint $blueprint,
        EntityDefinition $definition,
        array $primaryKeys,
        ?ResolveInfo $resolveInfo,
        Context $context,
    ): array {
        if ($primaryKeys === []) {
            return [];
        }
        $criteria = $this->createCriteria($blueprint, $definition, array_values(array_unique($primaryKeys)), $resolveInfo, $context);

        return $context->enableInheritance(
            fn(Context $context): array => $this->entityManager->findBy($blueprint->definitionClass, $criteria, $context)->getElements(),
        );
    }

    /**
     * Decodes the Relay {@see GlobalId} and delegates to
     * {@see fetchOneByPrimaryKey()}. Returns `null` when the decoded
     * type does not match the blueprint's published type name; this
     * mirrors the existing `<entity>(id: …)` behaviour where a mistyped
     * client cursor is treated as "not found", not "bad request".
     *
     * @param EntityDefinition<Entity> $definition
     * @throws InvalidGlobalIdException if the input cannot be decoded
     *     at all.
     */
    public function fetchOneByGlobalId(
        EntityBlueprint $blueprint,
        EntityDefinition $definition,
        string $globalId,
        ?ResolveInfo $resolveInfo,
        Context $context,
    ): ?Entity {
        $decoded = GlobalId::decode($globalId);
        if ($decoded['typeName'] !== $blueprint->typeName) {
            return null;
        }

        return $this->fetchOneByPrimaryKey($blueprint, $definition, $decoded['id'], $resolveInfo, $context);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $primaryKeys
     */
    private function createCriteria(
        EntityBlueprint $blueprint,
        EntityDefinition $definition,
        array $primaryKeys,
        ?ResolveInfo $resolveInfo,
        Context $context,
    ): Criteria {
        $criteria = new Criteria($primaryKeys);
        foreach ($blueprint->eagerLoadAssociations as $association) {
            $criteria->addAssociation($association);
        }
        // Row-level scoping: without it a caller who guesses an id reads a row that belongs to someone else.
        foreach ($this->readCriteriaFilterRegistry->filtersFor($blueprint->definitionClass, $context) as $filter) {
            $criteria->addFilter($filter);
        }
        if ($resolveInfo !== null) {
            $this->resolveInfoToCriteria->applyTo($criteria, $resolveInfo, $definition);
        }

        return $criteria;
    }
}
