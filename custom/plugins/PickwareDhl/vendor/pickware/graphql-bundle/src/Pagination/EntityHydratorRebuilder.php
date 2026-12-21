<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use Pickware\GraphqlBundle\Exposure\ConnectionResolver;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityHydrator;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Framework helper for hand-tuned {@see ConnectionResolver}s.
 *
 * Two rebuild paths covering the spectrum of "I bypassed the DAL — please give
 * me back DAL Entities":
 *
 *  - {@see rebuildFromIds()} — the default, "single keyed lookup" path. Use
 *    when a hand-tuned DBAL query produced a list of primary keys (typical for
 *    fast filtering / pagination paths) and the caller wants the framework to
 *    re-load full Entities via the {@see EntityRepository}. Pre-loaded
 *    associations can be requested through the `$associations` argument.
 *  - {@see rebuildFromRows()} — opt-in fast rehydration that hands raw,
 *    aliased DBAL rows directly to Shopware's {@see EntityHydrator}. Use when
 *    the custom resolver already SELECTed every column needed for the
 *    response, so a second round-trip would be wasteful. Callers must follow
 *    the DBAL aliasing convention used by Shopware (`<rootAlias>.<property>`)
 *    so the hydrator can decode field serializers correctly.
 *
 * Both paths return a populated {@see EntityCollection} that the framework's
 * Connection wrapper can paginate / serialize without further conversion.
 */
final class EntityHydratorRebuilder
{
    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly EntityHydrator $entityHydrator,
    ) {}

    /**
     * Returns entities in the same order as the input `$ids` so callers can
     * preserve the deliberate sort produced by their DBAL query (DAL `search()`
     * does not guarantee result ordering for `Criteria(ids:)` lookups).
     *
     * @param list<string> $ids DAL primary keys (lower-case hex UUIDs).
     * @param list<string> $associations DAL association names to eager-load
     *                                   on the rebuild query.
     *
     * @return EntityCollection<Entity>
     */
    public function rebuildFromIds(
        string $entityName,
        array $ids,
        Context $context,
        array $associations = [],
    ): EntityCollection {
        if ($ids === []) {
            return new EntityCollection();
        }

        $repository = $this->definitionInstanceRegistry->getRepository($entityName);
        $criteria = new Criteria($ids);
        foreach ($associations as $association) {
            $criteria->addAssociation($association);
        }

        /** @var EntityCollection<Entity> $entities */
        $entities = $repository->search($criteria, $context)->getEntities();

        $ordered = [];
        foreach ($ids as $id) {
            $entity = $entities->get($id);
            if ($entity !== null) {
                $ordered[] = $entity;
            }
        }

        /** @var EntityCollection<Entity> $orderedCollection */
        $orderedCollection = new EntityCollection($ordered);

        return $orderedCollection;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, mixed>> $rows Raw DBAL rows aliased per
     *                                         Shopware's `<rootAlias>.<property>`
     *                                         convention.
     * @param array<string|array<string>> $partial Optional partial-projection
     *                                             hint forwarded to {@see EntityHydrator}.
     *
     * @return EntityCollection<Entity>
     */
    public function rebuildFromRows(
        EntityDefinition $definition,
        array $rows,
        string $rootAlias,
        Context $context,
        array $partial = [],
    ): EntityCollection {
        $entityClass = $definition->getEntityClass();

        /** @var EntityCollection<Entity> $collection */
        $collection = new ($definition->getCollectionClass())();

        return $this->entityHydrator->hydrate(
            $collection,
            $entityClass,
            $definition,
            $rows,
            $rootAlias,
            $context,
            $partial,
        );
    }
}
