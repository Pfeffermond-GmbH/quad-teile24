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

use LogicException;
use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\KeysetDirection;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Pickware\GraphqlBundle\Exposure\ReadCriteriaFilterRegistry;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

/**
 * Runs one keyset-paginated DAL query and assembles the resulting
 * {@see ConnectionResult}.
 *
 * Responsibilities:
 *  - resolve and validate the page request (`first`, `after`),
 *  - apply the blueprint's keyset sort to the {@see Criteria},
 *  - apply the owning exposure's
 *    {@see EntityExposure::readCriteriaFilters()}, so every
 *    connection over this entity — the root list, a nested connection,
 *    a hand-tuned resolver delegating here — is narrowed to the rows
 *    the calling principal may see,
 *  - decode the `after` cursor when present and translate it into a
 *    DAL filter via {@see KeysetPredicateBuilder},
 *  - request `first + 1` rows so the resolver can detect `hasNextPage`
 *    without issuing a `COUNT(*)`,
 *  - delegate the result assembly (cursor encoding + `PageInfo`) to
 *    {@see KeysetConnectionAssembler}.
 *
 * The query reads with DAL inheritance enabled so a variant reports the
 * values it actually sells under — see "Read prices" in the bundle
 * README.
 *
 * The query itself goes through the monorepo's {@see EntityManager}
 * instead of a direct {@see EntityRepository},
 * matching the contract that all generated reads share one
 * execution service.
 */
final readonly class KeysetConnectionExecutor
{
    public function __construct(
        private EntityManager $entityManager,
        private KeysetCursorCodec $codec,
        private KeysetPredicateBuilder $predicateBuilder,
        private KeysetConnectionAssembler $assembler,
        private ReadCriteriaFilterRegistry $readCriteriaFilterRegistry,
    ) {}

    /**
     * @param array{first?: int|null, after?: string|null} $arguments
     *
     * @return ConnectionResult<Entity>
     */
    public function execute(
        EntityBlueprint $blueprint,
        Criteria $criteria,
        Context $context,
        array $arguments,
    ): ConnectionResult {
        if ($blueprint->keysetSort === null) {
            throw new LogicException(sprintf(
                'Entity blueprint for "%s" cannot be paginated by keyset because no keyset sort was compiled.',
                $blueprint->typeName,
            ));
        }

        // Clone before mutating: callers reuse the Criteria across requests
        // (e.g. node loaders, hand-tuned ConnectionResolvers), and adding
        // sortings/filters/limits in-place would leak pagination state.
        $criteria = clone $criteria;

        foreach ($this->readCriteriaFilterRegistry->filtersFor($blueprint->definitionClass, $context) as $filter) {
            $criteria->addFilter($filter);
        }

        $page = ConnectionPageRequest::fromArguments($arguments);
        $spec = $blueprint->keysetSort;

        foreach ($spec->columns as $column) {
            $criteria->addSorting(new FieldSorting(
                $column->field,
                $column->direction === KeysetDirection::Asc ? FieldSorting::ASCENDING : FieldSorting::DESCENDING,
            ));
        }

        $hasPreviousPage = false;
        if ($page->after !== null) {
            $cursorState = $this->decodeAfterCursor($page->after, $blueprint, $spec);
            $criteria->addFilter($this->predicateBuilder->build(
                $cursorState,
                $this->entityManager->getEntityDefinition($blueprint->definitionClass),
            ));
            $hasPreviousPage = true;
        }

        $criteria->setLimit($page->first + 1);
        $criteria->setOffset(0);

        $collection = $context->enableInheritance(
            fn(Context $context): EntityCollection => $this->entityManager->findBy($blueprint->definitionClass, $criteria, $context),
        );
        $rows = array_values($collection->getElements());

        $hasMore = count($rows) > $page->first;
        if ($hasMore) {
            $rows = array_slice($rows, 0, $page->first);
        }

        return $this->assembler->assemble(
            rows: $rows,
            spec: $spec,
            typeName: $blueprint->typeName,
            hasMore: $hasMore,
            hasPreviousPage: $hasPreviousPage,
        );
    }

    private function decodeAfterCursor(
        string $after,
        EntityBlueprint $blueprint,
        KeysetSpec $spec,
    ): KeysetCursorState {
        try {
            $state = $this->codec->decode(new Cursor($after));
        } catch (InvalidCursorException $e) {
            throw new GraphQLValidationException(
                'Cursor argument `after` is not a valid keyset cursor: ' . $e->getMessage(),
                ['argument' => 'after'],
                $e,
            );
        }

        if ($state->typeName !== $blueprint->typeName) {
            throw new GraphQLValidationException(
                sprintf(
                    'Cursor argument `after` was minted for type "%s" but the connection returns "%s".',
                    $state->typeName,
                    $blueprint->typeName,
                ),
                ['argument' => 'after'],
            );
        }

        if (!$state->sort->hasSameOrderingAs($spec->columns)) {
            throw new GraphQLValidationException(
                'Cursor argument `after` was minted against a different keyset sort than the connection currently uses.',
                ['argument' => 'after'],
            );
        }

        return $state;
    }
}
