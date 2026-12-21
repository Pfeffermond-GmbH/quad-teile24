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
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;
use Pickware\PhpStandardLibrary\Collection\Sorting\Comparator;
use RuntimeException;
use Shopware\Core\Framework\Struct\Collection;
use Stringable;
use Traversable;

/**
 * Keep this object immutable!
 *
 * @template Element
 * @implements ArrayAccess<int, Element>
 * @implements IteratorAggregate<int, Element>
 */
class ImmutableCollection implements ArrayAccess, IteratorAggregate, Countable, JsonSerializable
{
    /**
     * @var list<Element>
     */
    private readonly array $elements;

    /**
     * @param Element[]|Collection<Element> $elements
     */
    final public function __construct(Collection|array $elements = [])
    {
        $this->elements = array_values(($elements instanceof Collection) ? $elements->getElements() : $elements);
    }

    /**
     * Shortcut method so you do not have to use the `new` keyword
     * @template PassedElement
     * @param Collection<PassedElement>|array<PassedElement> $elements
     * @return static<PassedElement>
     */
    final public static function create(Collection|array $elements = []): static
    {
        return new static($elements);
    }

    /**
     * @template PassedElement
     * @param ($class is null ? list<mixed> : list<array<string, mixed>>) $array
     * @param null|class-string<PassedElement> $class
     * @return ($class is null ? static : static<PassedElement>)
     */
    public static function fromArray(array $array, ?string $class = null): static
    {
        if ($class) {
            return self::create($array)->map([$class, 'fromArray'], static::class);
        }

        return static::create($array);
    }

    final public function offsetExists(mixed $offset): bool
    {
        return isset($this->elements[$offset]);
    }

    /**
     * @return Element
     */
    final public function offsetGet(mixed $offset): mixed
    {
        return $this->elements[$offset];
    }

    final public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new RuntimeException('Cannot set a value on an immutable collection.');
    }

    final public function offsetUnset(mixed $offset): void
    {
        throw new RuntimeException('Cannot unset a value on an immutable collection.');
    }

    /**
     * @return array<int, Element>
     */
    final public function jsonSerialize(): array
    {
        return $this->elements;
    }

    /**
     * @param ?callable(Element):bool $callback
     * @return static<Element>
     */
    final public function filter(?callable $callback = null): static
    {
        return new static(array_values(array_filter($this->elements, $callback)));
    }

    /**
     * Only applicable to collections of arrays (value tuples).
     *
     * @param callable(mixed, mixed):bool $callback callback with one or more arguments. The elements of
     *      this collection will be spread out as arguments to the callback.
     */
    final public function filterTuple(callable $callback): static
    {
        return $this->filter(fn($elements) => $callback(...$elements));
    }

    /**
     * @template MappedElement
     * @template Return of self
     * @param callable(Element):MappedElement $callback
     * @param ?class-string<Return> $returnType With this you can change the type of the returned collection
     *      if you have an explicit implementation for ImmutableCollection<MappedElement>
     * @return ($returnType is null ? self<MappedElement> : Return)
     */
    final public function map(callable $callback, ?string $returnType = null): self
    {
        $returnType ??= self::class;
        if (!is_a($returnType, self::class, allow_string: true)) {
            throw new InvalidArgumentException(
                sprintf('Passed return type %s does not inherit from %s.', $returnType, self::class),
            );
        }

        return new $returnType(array_map($callback, $this->elements));
    }

    /**
     * Only applicable to collections of arrays (value tuples).
     *
     * @template MappedElement
     * @template Return of self
     * @param callable(mixed, mixed):MappedElement $callback callback with two arguments. The elements of
     *     this collection will be spread out as arguments to the callback.
     * @param ?class-string<Return> $returnType With this you can change the type of the returned collection
     *      if you have an explicit implementation for ImmutableCollection<MappedElement>
     * @return ($returnType is null ? self<MappedElement> : Return)
     */
    final public function mapTuple(callable $callback, ?string $returnType = null): self
    {
        $returnType ??= self::class;

        return $this->map(fn($elements) => $callback(...$elements), $returnType);
    }

    /**
     * @template OtherElement
     * @param self<OtherElement> $other
     * @return self<array{Element, OtherElement}>
     */
    final public function zip(self $other): self
    {
        return new self(array_map(null, $this->elements, $other->elements));
    }

    /**
     * @template Carry
     * @param Carry $initialValue
     * @param callable(Carry, Element):Carry $callback
     * @return Carry
     */
    final public function reduce(mixed $initialValue, callable $callback): mixed
    {
        return array_reduce($this->elements, $callback, $initialValue);
    }

    final public function sum(): float|int
    {
        return array_sum($this->elements);
    }

    /**
     * @param ImmutableCollection<Element> $other
     * @return static<Element>
     */
    final public function merge(self $other): static
    {
        if ($other::class !== $this::class) {
            throw new InvalidArgumentException('Can only merge instances of the same type.');
        }

        return new static(array_merge($this->elements, $other->elements));
    }

    /**
     * @return Traversable<Element>
     */
    final public function getIterator(): Traversable
    {
        yield from $this->elements;
    }

    final public function count(): int
    {
        return count($this->elements);
    }

    final public function isEmpty(): bool
    {
        return empty($this->elements);
    }

    /**
     * @param self<Element> $other
     */
    final public function equals(self $other): bool
    {
        if ($other::class !== $this::class) {
            throw new InvalidArgumentException('Can only compare instances of the same type.');
        }

        return $this->elements === $other->elements;
    }

    /**
     * @return list<Element>
     */
    final public function asArray(): array
    {
        return $this->elements;
    }

    /**
     * Splits this collection into chunks of the given size.
     *
     * @param positive-int $size length of each chunk
     * @return self<Element>[]
     */
    public function chunk(int $size): array
    {
        return array_map(fn(array $chunk) => new self($chunk), array_chunk($this->elements, $size));
    }

    /**
     * @param Element $search
     */
    final public function containsElementEqualTo(mixed $search): bool
    {
        return in_array($search, $this->elements, strict: false);
    }

    /**
     * @param Element $search
     */
    final public function containsElementIdenticalTo(mixed $search): bool
    {
        return in_array($search, $this->elements, strict: true);
    }

    /**
     * @param callable(Element):bool $predicate
     */
    final public function containsElementSatisfying(callable $predicate): bool
    {
        return $this->first($predicate) !== null;
    }

    /**
     * @param callable(Element):bool $predicate
     */
    final public function checkAllElementsSatisfy(callable $predicate): bool
    {
        foreach ($this->elements as $element) {
            if (!$predicate($element)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param callable(Element):bool|null $callback
     * @return ?Element
     */
    final public function first(?callable $callback = null): mixed
    {
        if (!$callback) {
            return $this->elements[0] ?? null;
        }

        foreach ($this->elements as $element) {
            if ($callback($element)) {
                return $element;
            }
        }

        return null;
    }

    /**
     * @param Element $search
     * @return ?int the index of the element in the array if it is found, null otherwise.
     */
    final public function indexOfElementIdenticalTo(mixed $search): ?int
    {
        $index = array_search(needle: $search, haystack: $this->elements, strict: true);

        return $index === false ? null : $index;
    }

    /**
     * @param Element $search
     * @return ?int the index of the element in the array if it is found, null otherwise.
     */
    final public function indexOfElementEqualTo(mixed $search): ?int
    {
        $index = array_search(needle: $search, haystack: $this->elements, strict: false);

        return $index === false ? null : $index;
    }

    /**
     * Returns a new instance with all duplicates removed. Without a selector, elements are deduplicated by their
     * PHP string representation (equivalent to array_unique with SORT_STRING). With a selector, elements are
     * deduplicated by the value the selector derives from each element; the first occurrence is kept.
     *
     * @param (callable(Element):array-key)|null $selector
     * @return static<Element>
     */
    final public function deduplicate(?callable $selector = null): static
    {
        if ($selector === null) {
            return new static(array_values(array_unique($this->elements, SORT_STRING)));
        }

        $uniqueElementsByIdentity = [];
        foreach ($this->elements as $element) {
            $identity = $selector($element);
            $uniqueElementsByIdentity[$identity] ??= $element;
        }

        return new static(array_values($uniqueElementsByIdentity));
    }

    /**
     * Returns a new instance with all elements sorted by the given comparator.
     *
     * @param Comparator<Element>|callable(Element, Element):int|null $comparator
     * @return static<Element>
     * @see usort()
     */
    final public function sorted(Comparator|callable|null $comparator = null): static
    {
        if ($comparator === null) {
            $callback = fn($lhs, $rhs) => $lhs <=> $rhs;
        } elseif ($comparator instanceof Comparator) {
            $callback = $comparator->compare(...);
        } else {
            $callback = $comparator;
        }

        // copy elements to not change self
        $elements = $this->elements;
        usort($elements, $callback);

        return new static($elements);
    }

    /**
     * Returns a new instance with all elements sorted by a key computed from the given key selector.
     *
     * @template Key
     * @param callable(Element):Key $keySelector
     * @param Comparator<Key>|callable(Key, Key):int|null $keyComparator
     * @return static<Element>
     * @see usort()
     */
    final public function sortedBy(callable $keySelector, Comparator|callable|null $keyComparator = null): static
    {
        // Decorate: compute keys only once
        $decorated = array_map(
            fn($element) => [
                'element' => $element,
                'key' => $keySelector($element),
            ],
            $this->elements,
        );

        if ($keyComparator === null) {
            $callback = fn($lhs, $rhs) => $lhs['key'] <=> $rhs['key'];
        } elseif ($keyComparator instanceof Comparator) {
            $callback = fn($lhs, $rhs) => $keyComparator->compare($lhs['key'], $rhs['key']);
        } else {
            $callback = fn($lhs, $rhs) => $keyComparator($lhs['key'], $rhs['key']);
        }

        usort($decorated, $callback);

        return new static(array_column($decorated, 'element'));
    }

    /**
     * @template MappedElement
     * @template Return of self
     * @param callable(Element):(MappedElement[]|self<MappedElement>|Collection<MappedElement>) $callback
     * @param ?class-string<Return> $returnType With this you can change the type of the returned collection
     *      if you have an explicit implementation for ImmutableCollection<MappedElement>
     * @return ($returnType is null ? self<MappedElement> : Return)
     */
    final public function flatMap(callable $callback, ?string $returnType = null): self
    {
        $returnType ??= self::class;
        if (!is_a($returnType, self::class, allow_string: true)) {
            throw new InvalidArgumentException(
                sprintf('Passed return type %s does not inherit from %s.', $returnType, self::class),
            );
        }

        $arrays = $this
            ->map($callback)
            ->map(function(array|self|Collection $collection) {
                if ($collection instanceof self) {
                    return $collection->asArray();
                }
                if ($collection instanceof Collection) {
                    return array_values($collection->getElements());
                }

                return $collection;
            })
            ->elements;

        return new $returnType(array_merge(...$arrays));
    }

    final public function forEach(callable $closure): void
    {
        foreach ($this->elements as $element) {
            $closure($element);
        }
    }

    /**
     * Applies a callback to each element of the collection and removes all null values afterward.
     *
     * @template MappedElement
     * @template Return of self
     * @param callable(Element):(MappedElement|null) $callback
     * @param ?class-string<Return> $returnType With this you can change the type of the returned collection
     *      if you have an explicit implementation for ImmutableCollection<MappedElement>
     * @return ($returnType is null ? self<MappedElement> : Return)
     */
    final public function compactMap(callable $callback, ?string $returnType = null): self
    {
        $returnType ??= self::class;

        return $this->map($callback, $returnType)->filter(fn($element) => $element !== null);
    }

    /**
     * @template Key of (int|string)
     * @template AggregatedValue
     * @param callable(Element):Key $groupKeyProvider
     * @param callable(ImmutableCollection<Element>):AggregatedValue|null $aggregator
     * @return ($aggregator is null ? array<Key, static<Element>> : array<Key, AggregatedValue>)
     */
    public function groupBy(callable $groupKeyProvider, ?callable $aggregator = null): array
    {
        $groups = [];
        foreach ($this->elements as $element) {
            $groupKey = $groupKeyProvider($element);
            $groups[$groupKey][] = $element;
        }

        if ($aggregator === null) {
            $aggregator = fn(mixed $value) => $value;
        }

        foreach ($groups as $groupKey => $groupElements) {
            $groups[$groupKey] = $aggregator(new static($groupElements));
        }

        return $groups;
    }

    /**
     * This is like PHP's array_diff, but with a strict comparison.
     *
     * @param self<Element> $other
     * @return static<Element>
     */
    final public function getElementsNotIdenticallyContainedIn(self $other): static
    {
        return $this->filter(fn($element) => !$other->containsElementIdenticalTo($element));
    }

    /**
     * Converts this collection into a Map keyed by the value returned by the key selector.
     * Throws a RuntimeException if multiple elements map to the same key.
     *
     * @template Key of array-key|Stringable
     * @param callable(Element): Key $keySelector
     * @return Map<Key, Element>
     */
    final public function asMap(callable $keySelector): Map
    {
        $map = new Map();
        foreach ($this->elements as $element) {
            $key = $keySelector($element);
            if ($map->has($key)) {
                throw new RuntimeException(sprintf(
                    'Multiple elements map to the same key "%s".',
                    $key,
                ));
            }
            $map->set($key, $element);
        }

        return $map;
    }

    /**
     * Converts this collection into a CountingMap that sums the counts of the elements sharing a key.
     *
     * @template Key of array-key
     * @param callable(Element): Key $keySelector
     * @param callable(Element): int $countSelector
     * @return CountingMap<Key>
     */
    final public function mapToCountingMap(callable $keySelector, callable $countSelector): CountingMap
    {
        $countingMap = new CountingMap();
        foreach ($this->elements as $element) {
            $countingMap->add($keySelector($element), $countSelector($element));
        }

        return $countingMap;
    }

    /**
     * Converts this collection into a Map where each key maps to a list of elements that share
     * that key.
     *
     * @template Key of array-key|Stringable
     * @param callable(Element): Key $keySelector
     * @return Map<Key, list<Element>>
     */
    final public function asGroupedMap(callable $keySelector): Map
    {
        $map = new Map();
        foreach ($this->elements as $element) {
            $key = $keySelector($element);
            $existing = $map->get($key) ?? [];
            $existing[] = $element;
            $map->set($key, $existing);
        }

        return $map;
    }

    /**
     * @return Element|null
     */
    final public function minimum(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        return min($this->elements);
    }
}
