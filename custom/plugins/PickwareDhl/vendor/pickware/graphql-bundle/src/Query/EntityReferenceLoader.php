<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use GraphQL\Deferred;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Type\Definition\ResolveInfo;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use WeakMap;

/**
 * Loads the entities that one {@see EntityReference} field references, batched per field node: every row of a
 * result that selects the field defers its ids, and the first deferred value to resolve loads the ids of all rows
 * in one query with the field's selection. The batches are keyed by the request's AST node, so they never outlive
 * the request.
 */
#[Exclude]
final class EntityReferenceLoader
{
    /** @var WeakMap<FieldNode, EntityReferenceBatch> */
    private WeakMap $batches;

    /**
     * @param callable(list<string>, ResolveInfo, Context): array<string, Entity> $fetch
     */
    public function __construct(private readonly mixed $fetch)
    {
        $this->batches = new WeakMap();
    }

    public function loadOne(?string $id, ResolveInfo $resolveInfo, Context $context): ?Deferred
    {
        if ($id === null) {
            return null;
        }
        $batch = $this->enqueue([$id], $resolveInfo, $context);

        return new Deferred(fn(): ?Entity => $this->load($batch)[$id] ?? null);
    }

    /**
     * @param list<string> $ids
     */
    public function loadMany(array $ids, ResolveInfo $resolveInfo, Context $context): Deferred
    {
        $batch = $this->enqueue($ids, $resolveInfo, $context);

        return new Deferred(function() use ($batch, $ids): array {
            $entities = $this->load($batch);

            return array_values(array_filter(array_map(static fn(string $id): ?Entity => $entities[$id] ?? null, $ids)));
        });
    }

    /**
     * @param list<string> $ids
     */
    private function enqueue(array $ids, ResolveInfo $resolveInfo, Context $context): EntityReferenceBatch
    {
        $fieldNode = $resolveInfo->fieldNodes[0];
        $batch = $this->batches[$fieldNode] ?? null;
        // Rows that reach the field after its batch was loaded, e.g. because their parent was deferred, start a new one.
        if ($batch === null || $batch->entities !== null) {
            $batch = new EntityReferenceBatch($resolveInfo, $context);
            $this->batches[$fieldNode] = $batch;
        }
        foreach ($ids as $id) {
            $batch->ids[$id] = true;
        }

        return $batch;
    }

    /**
     * @return array<string, Entity>
     */
    private function load(EntityReferenceBatch $batch): array
    {
        $batch->entities ??= ($this->fetch)(array_keys($batch->ids), $batch->resolveInfo, $batch->context);

        return $batch->entities;
    }
}
