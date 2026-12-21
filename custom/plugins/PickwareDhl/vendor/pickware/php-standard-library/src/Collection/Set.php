<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PhpStandardLibrary\Collection;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * @template T of array-key
 * @implements IteratorAggregate<int, T>
 */
class Set implements Countable, IteratorAggregate
{
    /**
     * @var array<T, true>
     */
    private array $elements = [];

    /**
     * @param iterable<T>|null $elements
     */
    final public function __construct(?iterable $elements = null)
    {
        foreach ($elements ?? [] as $element) {
            $this->elements[$element] = true;
        }
    }

    /**
     * @param iterable<T> $elements
     */
    public static function create(iterable $elements = []): static
    {
        return new static($elements);
    }

    /**
     * @param T $element
     */
    public function add(int|string $element): void
    {
        $this->elements[$element] = true;
    }

    /**
     * @param T $element
     */
    public function contains(int|string $element): bool
    {
        return isset($this->elements[$element]);
    }

    /**
     * @param T $element
     */
    public function remove(int|string $element): void
    {
        unset($this->elements[$element]);
    }

    public function count(): int
    {
        return count($this->elements);
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * @return list<T>
     */
    public function toArray(): array
    {
        return array_keys($this->elements);
    }

    /**
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->toArray());
    }
}
