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

/**
 * Picks the effective default sort for one entity exposure.
 *
 * Resolution order, in priority:
 *  1. The exposure-declared `defaultSort()` (when non-empty).
 *  2. The implicit default `createdAt DESC, id ASC` if and only if both
 *     `createdAt` and `id` exist as DAL properties on the underlying
 *     entity definition.
 *  3. `id ASC` if only `id` exists.
 *  4. Empty list otherwise — the auto-generated Connection falls back to
 *     the DAL's natural ordering.
 *
 * The check is against DAL property names, not the GraphQL surface — a
 * deterministic tiebreaker is valuable even when the underlying field
 * is hidden from the public schema.
 */
final readonly class DefaultSortResolver
{
    /**
     * @param list<string> $availableDalPropertyNames Property names that
     *     actually exist on the entity definition (not just the exposed
     *     scalar field set).
     * @param list<array{field: string, direction: 'ASC'|'DESC'}> $declaredSort
     *
     * @return list<array{field: string, direction: 'ASC'|'DESC'}>
     */
    public function resolve(array $availableDalPropertyNames, array $declaredSort): array
    {
        if ($declaredSort !== []) {
            return $declaredSort;
        }

        $available = array_flip($availableDalPropertyNames);
        $hasCreatedAt = isset($available['createdAt']);
        $hasId = isset($available['id']);

        if ($hasCreatedAt && $hasId) {
            return [
                [
                    'field' => 'createdAt',
                    'direction' => 'DESC',
                ],
                [
                    'field' => 'id',
                    'direction' => 'ASC',
                ],
            ];
        }

        if ($hasId) {
            return [
                [
                    'field' => 'id',
                    'direction' => 'ASC',
                ],
            ];
        }

        return [];
    }
}
