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

use Pickware\GraphqlBundle\Pagination\KeysetCursorState;
use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Ordered list of {@see KeysetColumn}s. The cursor codec and the
 * connection executor compare two collections to detect when a cursor
 * was minted against a different sort order than the connection
 * currently uses; centralizing that comparison here keeps the
 * `column-by-column equality` logic next to the data.
 *
 * Callers ({@see KeysetSpec}, {@see KeysetCursorState})
 * are responsible for ensuring at least one column is provided — the
 * base class constructor cannot be overridden to enforce that here.
 *
 * @extends ImmutableCollection<KeysetColumn>
 */
#[Exclude]
final class KeysetColumnCollection extends ImmutableCollection
{
    /**
     * @param array{elements: list<KeysetColumn>} $state
     */
    public static function __set_state(array $state): self
    {
        return new self($state['elements']);
    }

    public function withAppended(KeysetColumn $column): self
    {
        return new self([...$this->asArray(), $column]);
    }

    /**
     * Structural equality on `field` and `direction`. The inherited
     * {@see ImmutableCollection::equals()} uses strict identity on the
     * elements, which would always return `false` here because the
     * {@see KeysetColumn} instances on a decoded cursor are never the
     * same instances as those on the live exposure's spec.
     */
    public function hasSameOrderingAs(self $other): bool
    {
        if (count($this) !== count($other)) {
            return false;
        }
        foreach ($this as $i => $column) {
            $otherColumn = $other[$i];
            if ($column->field !== $otherColumn->field || $column->direction !== $otherColumn->direction) {
                return false;
            }
        }

        return true;
    }
}
