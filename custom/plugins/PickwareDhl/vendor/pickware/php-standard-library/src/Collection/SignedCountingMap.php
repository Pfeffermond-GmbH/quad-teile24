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

use ArrayAccess;
use Countable;
use Iterator;
use JsonSerializable;
use stdClass;

/**
 * A map that associates keys with integer counts, including negative values.
 * Zero entries are normalized away (not stored).
 *
 * @template Key of array-key
 * @implements ArrayAccess<Key, int>
 * @implements Iterator<Key, int>
 */
class SignedCountingMap implements Countable, ArrayAccess, Iterator, JsonSerializable
{
    /** @var array<Key, int> */
    protected array $data = [];

    /**
     * @param array<Key, int>|null $initial
     */
    final public function __construct(?array $initial = null)
    {
        foreach ($initial ?? [] as $key => $value) {
            $this->set($key, $value);
        }
    }

    /**
     * @param Key $key
     */
    public function set(int|string $key, int $amount): void
    {
        if ($amount === 0) {
            unset($this->data[$key]);

            return;
        }
        $this->data[$key] = $amount;
    }

    /**
     * @template T of array-key
     * @param list<array{T, int}> $tuples
     * @return static<T>
     */
    final public static function fromTuples(array $tuples): static
    {
        $countingMap = new static();
        foreach ($tuples as [$key, $amount]) {
            $countingMap->add($key, $amount);
        }

        return $countingMap;
    }

    /**
     * @param Key $key
     */
    final public function add(int|string $key, int $amount): void
    {
        $newAmount = ($this->data[$key] ?? 0) + $amount;
        $this->set($key, $newAmount);
    }

    /**
     * @param Key $key
     */
    final public function get(int|string $key): int
    {
        return $this->data[$key] ?? 0;
    }

    /**
     * @param Key $key
     */
    final public function has(int|string $key): bool
    {
        return isset($this->data[$key]);
    }

    final public function count(): int
    {
        return count($this->data);
    }

    /**
     * @param self<Key> $other
     */
    public function addMap(self $other): void
    {
        foreach ($other->data as $key => $amount) {
            $this->add($key, $amount);
        }
    }

    /**
     * @param self<Key> $other
     */
    public function subtractMap(self $other): void
    {
        foreach ($other->data as $key => $amount) {
            $newAmount = ($this->data[$key] ?? 0) - $amount;
            $this->set($key, $newAmount);
        }
    }

    /**
     * @param self<Key> $other
     */
    final public function equals(self $other): bool
    {
        return $this->data == $other->data;
    }

    /**
     * @return list<Key>
     */
    final public function getKeys(): array
    {
        return array_keys($this->data);
    }

    final public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * @param array<Key> $keys
     * @return static<Key>
     */
    final public function filterKeys(array $keys): static
    {
        return new static(array_intersect_key($this->data, array_flip($keys)));
    }

    /**
     * Ties are broken by the smallest key, compared as strings.
     *
     * @return Key|null null only when the map is empty
     */
    final public function getKeyWithHighestCount(): int|string|null
    {
        $keys = $this->getKeys();
        sort($keys, SORT_STRING);

        $keyWithHighestCount = null;
        foreach ($keys as $key) {
            if ($keyWithHighestCount === null || $this->data[$key] > $this->data[$keyWithHighestCount]) {
                $keyWithHighestCount = $key;
            }
        }

        return $keyWithHighestCount;
    }

    final public function current(): false|int
    {
        return current($this->data);
    }

    final public function next(): void
    {
        next($this->data);
    }

    final public function key(): string|int|null
    {
        return key($this->data);
    }

    final public function valid(): bool
    {
        return key($this->data) !== null;
    }

    final public function rewind(): void
    {
        reset($this->data);
    }

    /**
     * @param Key $offset
     */
    final public function offsetExists(mixed $offset): bool
    {
        return $this->has($offset);
    }

    /**
     * @param Key $offset
     */
    final public function offsetGet(mixed $offset): int
    {
        return $this->get($offset);
    }

    /**
     * @param Key $offset
     * @param int $value
     */
    final public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->set($offset, $value);
    }

    /**
     * @param Key $offset
     */
    final public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }

    /**
     * @return array<Key, int>
     */
    final public function asArray(): array
    {
        return $this->data;
    }

    /**
     * @template ReturnType
     * @param callable(Key, int):ReturnType $callback
     * @return list<ReturnType>
     */
    final public function mapToList(callable $callback): array
    {
        return array_map(
            $callback,
            array_keys($this->data),
            $this->data,
        );
    }

    /**
     * @template ReturnType
     * @param callable(Key, int):ReturnType $callback
     * @return ImmutableCollection<ReturnType>
     */
    final public function mapToImmutableCollection(callable $callback): ImmutableCollection
    {
        return ImmutableCollection::fromArray($this->mapToList($callback));
    }

    final public function jsonSerialize(): mixed
    {
        return empty($this->data) ? new stdClass() : $this->data;
    }
}
