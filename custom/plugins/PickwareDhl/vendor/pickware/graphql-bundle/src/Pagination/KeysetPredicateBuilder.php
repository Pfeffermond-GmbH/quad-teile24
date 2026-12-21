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
use Pickware\GraphqlBundle\Exposure\KeysetColumn;
use Pickware\GraphqlBundle\Exposure\KeysetDirection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\NotFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Translates a {@see KeysetCursorState} (the decoded `after` cursor) into
 * a DAL {@see Filter} that selects rows strictly after the cursor under
 * the sort spec the cursor was minted against.
 *
 * For a sort spec `[c1 dir1, c2 dir2, ..., cN dirN]` and the cursor's
 * values `[v1, v2, ..., vN]`, the produced predicate is the disjunction
 *
 *     (c1 after1 v1)
 *  OR (c1 = v1 AND c2 after2 v2)
 *  OR (c1 = v1 AND c2 = v2 AND c3 after3 v3)
 *  OR ...
 *  OR (c1 = v1 AND ... AND c{N-1} = v{N-1} AND cN afterN vN)
 *
 * where `=` against a NULL cursor value means `IS NULL` (the DAL's
 * {@see EqualsFilter} already translates this) and `afterK` is the
 * NULL-aware "strictly after" comparison under MySQL's sort order
 * (NULLs first for ASC, last for DESC):
 *
 *  - ASC, non-null value: `cK > vK` (NULL rows sort before every value
 *    and are correctly excluded)
 *  - ASC, NULL value: `cK IS NOT NULL` (every non-null row sorts after
 *    the NULL block)
 *  - DESC, non-null value: `cK < vK OR cK IS NULL` (the NULL block
 *    sorts after every value)
 *  - DESC, NULL value: nothing sorts strictly after at this column —
 *    the whole disjunct is dropped and ties are resolved by the
 *    deeper disjuncts
 *
 * The last column MUST be a non-nullable unique tie-breaker (typically
 * `id`) so the strict comparison keeps the page boundary clean even
 * when several rows share leading column values.
 */
final readonly class KeysetPredicateBuilder
{
    /**
     * @param EntityDefinition<Entity> $definition
     */
    public function build(KeysetCursorState $state, EntityDefinition $definition): Filter
    {
        $disjuncts = [];
        $columns = $state->sort;
        $columnCount = count($columns);

        for ($k = 0; $k < $columnCount; $k++) {
            $tieColumn = $columns[$k];
            $strictlyAfter = self::buildStrictlyAfterFilter(
                $tieColumn,
                self::toRangeFilterValue($definition, $tieColumn->field, $state->values[$tieColumn->field]),
            );
            if ($strictlyAfter === null) {
                continue;
            }

            $conjuncts = [];
            for ($j = 0; $j < $k; $j++) {
                $field = $columns[$j]->field;
                $conjuncts[] = new EqualsFilter($field, $state->values[$field]);
            }
            $conjuncts[] = $strictlyAfter;

            $disjuncts[] = count($conjuncts) === 1 ? $conjuncts[0] : new MultiFilter(MultiFilter::CONNECTION_AND, $conjuncts);
        }

        if ($disjuncts === []) {
            throw new LogicException(
                'Keyset cursor does not admit a strictly-after predicate because every sort column is DESC with a '
                . 'NULL cursor value. Keyset specs must end with a non-nullable unique tie-breaker (typically `id`).',
            );
        }

        return count($disjuncts) === 1 ? $disjuncts[0] : new MultiFilter(MultiFilter::CONNECTION_OR, $disjuncts);
    }

    /**
     * Unlike {@see EqualsFilter}, the DAL binds a {@see RangeFilter} value as given, so a UUID column
     * would be compared against the ASCII bytes of the hex string.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private static function toRangeFilterValue(EntityDefinition $definition, string $field, mixed $value): mixed
    {
        $dalField = $definition->getField($field);
        if ($value !== null && ($dalField instanceof IdField || $dalField instanceof FkField)) {
            return Uuid::fromHexToBytes((string) $value);
        }

        return $value;
    }

    /**
     * Returns the NULL-aware "strictly after the cursor value" filter for
     * one column, or null when no row can sort strictly after it.
     */
    private static function buildStrictlyAfterFilter(KeysetColumn $column, mixed $value): ?Filter
    {
        if ($column->direction === KeysetDirection::Asc) {
            if ($value === null) {
                return new NotFilter(MultiFilter::CONNECTION_AND, [new EqualsFilter($column->field, null)]);
            }

            return new RangeFilter($column->field, [RangeFilter::GT => $value]);
        }

        if ($value === null) {
            return null;
        }

        return new MultiFilter(MultiFilter::CONNECTION_OR, [
            new RangeFilter($column->field, [RangeFilter::LT => $value]),
            new EqualsFilter($column->field, null),
        ]);
    }
}
