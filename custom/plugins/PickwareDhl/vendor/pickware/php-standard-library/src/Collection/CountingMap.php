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

use InvalidArgumentException;

/**
 * A counting map that only allows non-negative integer counts. This models a multiset or bag.
 *
 * @template Key of array-key
 * @extends SignedCountingMap<Key>
 */
class CountingMap extends SignedCountingMap
{
    /**
     * @param Key $key
     * @param non-negative-int $amount
     */
    public function set(int|string $key, int $amount): void
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Amount must be non-negative');
        }
        parent::set($key, $amount);
    }

    /**
     * @param CountingMap<Key> $other
     */
    public function subtractMap(SignedCountingMap $other): void
    {
        if (!$this->isSupersetOf($other)) {
            throw new InvalidArgumentException('Cannot subtract a map that is not a subset of the current map.');
        }

        parent::subtractMap($other);
    }

    /**
     * @param CountingMap<Key> $other
     */
    public function isSubsetOf(CountingMap $other): bool
    {
        foreach ($this->data as $key => $amount) {
            if ($amount > $other->get($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param SignedCountingMap<Key> $other
     */
    public function isSupersetOf(SignedCountingMap $other): bool
    {
        foreach ($other->data as $key => $amount) {
            if ($amount > $this->get($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the multiset intersection of this map and the given map. For each key present in both maps, the result
     * contains the minimum of the two counts. Keys present in only one map are excluded.
     *
     * @param CountingMap<Key> $other
     * @return CountingMap<Key>
     */
    public function intersect(CountingMap $other): CountingMap
    {
        $result = new CountingMap();
        foreach ($this->data as $key => $amount) {
            $result->set($key, min($amount, $other->get($key)));
        }

        return $result;
    }

    /**
     * @param non-negative-int $factor
     * @return CountingMap<Key>
     */
    public function multipliedBy(int $factor): CountingMap
    {
        $result = new CountingMap();
        foreach ($this->data as $key => $amount) {
            $result->add($key, $amount * $factor);
        }

        return $result;
    }

    /**
     * Returns the multiset union of this map and the given map. For each key present in either map, the result
     * contains the maximum of the two counts.
     *
     * @param CountingMap<Key> $other
     * @return CountingMap<Key>
     */
    public function union(CountingMap $other): CountingMap
    {
        $result = new CountingMap();
        foreach ($this->data as $key => $amount) {
            $result->set($key, max($amount, $other->get($key)));
        }
        foreach ($other->data as $key => $amount) {
            if (!$result->has($key)) {
                $result->set($key, $amount);
            }
        }

        return $result;
    }

    /**
     * Returns the multiset difference of this map and the given map. For each key, the result contains
     * max(this - other, 0). Keys whose result would be zero or negative are excluded.
     *
     * @param CountingMap<Key> $other
     * @return CountingMap<Key>
     */
    public function difference(CountingMap $other): CountingMap
    {
        $result = new CountingMap();
        foreach ($this->data as $key => $amount) {
            $remainder = $amount - $other->get($key);
            if ($remainder > 0) {
                $result->set($key, $remainder);
            }
        }

        return $result;
    }

    /**
     * @return non-negative-int the cardinality of this multiset
     */
    public function getTotalCount(): int
    {
        return array_sum($this->data);
    }

    /**
     * Returns how many times the given $other CountingMap is contained in this CountingMap.
     *
     * E.g. if this CountingMap contains ['A' => 4, 'B' => 2] and the given $other CountingMap
     * contains ['A' => 1, 'B' => 1], this method will return 2, because the $other CountingMap
     * is contained twice in this CountingMap.
     *
     * Note: An empty CountingMap is considered a subset of any CountingMap, therefore calling
     * this method with an empty CountingMap will throw an InvalidArgumentException.
     *
     * @param CountingMap<Key> $other
     * @return non-negative-int
     */
    public function countOccurrencesOf(CountingMap $other): int
    {
        if ($other->isEmpty()) {
            throw new InvalidArgumentException('Cannot count occurrences of an empty CountingMap.');
        }

        return $other
            ->mapToImmutableCollection(
                /** @return non-negative-int */
                function(int|string $key, int $amount): int {
                    /** @var non-negative-int $value */
                    $value = intdiv($this->get($key), $amount);

                    return $value;
                },
            )
            ->minimum();
    }
}
