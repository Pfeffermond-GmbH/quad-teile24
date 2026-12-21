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

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Opt-in keyset cursor specification returned from
 * {@see EntityExposure::keysetSort()}.
 *
 * The Connection resolver builds the cursor from the listed columns in order;
 * the last column MUST be a non-nullable unique tie-breaker (typically `id`).
 * Leading columns may be nullable — the cursor predicate handles NULL values
 * under MySQL's sort order (see {@see KeysetPredicateBuilder}).
 */
#[Exclude]
final class KeysetSpec
{
    public readonly KeysetColumnCollection $columns;

    /**
     * @param non-empty-list<KeysetColumn>|KeysetColumnCollection $columns
     */
    public function __construct(array|KeysetColumnCollection $columns)
    {
        $this->columns = $columns instanceof KeysetColumnCollection ? $columns : new KeysetColumnCollection($columns);
        if ($this->columns->isEmpty()) {
            throw new InvalidArgumentException('KeysetSpec requires at least one column.');
        }
    }

    /**
     * @param array{columns: non-empty-list<KeysetColumn>|KeysetColumnCollection} $state
     */
    public static function __set_state(array $state): self
    {
        return new self($state['columns']);
    }

    public static function ofColumn(string $field, KeysetDirection $direction = KeysetDirection::Asc): self
    {
        return new self([new KeysetColumn($field, $direction)]);
    }

    /**
     * Returns a new spec with an additional tie-breaker column appended.
     */
    public function thenBy(string $field, KeysetDirection $direction = KeysetDirection::Asc): self
    {
        return new self($this->columns->withAppended(new KeysetColumn($field, $direction)));
    }
}
