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

use InvalidArgumentException;
use Pickware\GraphqlBundle\Exposure\KeysetColumn;
use Pickware\GraphqlBundle\Exposure\KeysetColumnCollection;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Decoded payload of a keyset cursor.
 *
 * The cursor is opaque on the wire but server-side carries the GraphQL
 * type name and the sort spec it was minted against so the resolver can
 * reject cursors that no longer match the live exposure (the schema's
 * keyset spec was changed, the cursor was issued for a different field,
 * etc.) without silently producing a wrong page.
 *
 * Connection field identity is intentionally NOT part of the cursor:
 * a cursor minted for `products(...)` may be reused on a nested
 * `category.products(...)` connection of the same type and same sort
 * spec.
 */
#[Exclude]
final readonly class KeysetCursorState
{
    public KeysetColumnCollection $sort;

    /**
     * @param non-empty-list<KeysetColumn>|KeysetColumnCollection $sort
     * @param array<string, scalar|null> $values keyed by DAL property name,
     *     in the same order as `$sort`
     */
    public function __construct(
        public string $typeName,
        array|KeysetColumnCollection $sort,
        public array $values,
    ) {
        if ($typeName === '') {
            throw new InvalidArgumentException('KeysetCursorState requires a non-empty GraphQL type name.');
        }
        $this->sort = $sort instanceof KeysetColumnCollection ? $sort : new KeysetColumnCollection($sort);
        if ($this->sort->isEmpty()) {
            throw new InvalidArgumentException('KeysetCursorState requires at least one sort column.');
        }
        if (count($values) !== count($this->sort)) {
            throw new InvalidArgumentException(sprintf(
                'KeysetCursorState requires one value per sort column, got %d sort columns and %d values.',
                count($this->sort),
                count($values),
            ));
        }
        foreach ($this->sort as $column) {
            if (!array_key_exists($column->field, $values)) {
                throw new InvalidArgumentException(sprintf(
                    'KeysetCursorState is missing a value for sort column "%s".',
                    $column->field,
                ));
            }
        }
    }
}
