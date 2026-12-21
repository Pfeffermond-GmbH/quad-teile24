<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PhpStandardLibrary\Graph;

use InvalidArgumentException;

/**
 * A directed graph with edge capacities and a flow on them, maximized with Edmonds-Karp. The flow persists between
 * calls, so raising capacities and maximizing again adds to the flow found so far instead of starting over.
 */
class FlowNetwork
{
    /**
     * Small enough that summing a few unlimited flows does not overflow an int.
     */
    public const UNLIMITED = PHP_INT_MAX >> 2;

    /** @var array<string, int> */
    private array $indexByNodeId = [];

    /** @var array<int, array<int, int>> */
    private array $capacities = [];

    /**
     * Skew-symmetric: a flow of x from u to v is stored as +x at [u][v] and -x at [v][u].
     *
     * @var array<int, array<int, int>>
     */
    private array $flows = [];

    /**
     * Both directions of every edge, ascending by node index, so the search visits nodes in the order they were added.
     *
     * @var array<int, list<int>>
     */
    private array $residualNeighbors = [];

    public function addEdge(string $from, string $to, int $capacity): void
    {
        if ($from === $to) {
            throw new InvalidArgumentException(sprintf('An edge cannot lead from node \'%s\' to itself.', $from));
        }
        if ($capacity < 0) {
            throw new InvalidArgumentException(sprintf(
                'The capacity of the edge from \'%s\' to \'%s\' must not be negative, %d given.',
                $from,
                $to,
                $capacity,
            ));
        }
        $fromIndex = $this->getOrAddNode($from);
        $toIndex = $this->getOrAddNode($to);
        if (isset($this->capacities[$fromIndex][$toIndex]) || isset($this->capacities[$toIndex][$fromIndex])) {
            throw new InvalidArgumentException(sprintf(
                'There already is an edge between \'%s\' and \'%s\'.',
                $from,
                $to,
            ));
        }

        $this->capacities[$fromIndex][$toIndex] = $capacity;
        $this->flows[$fromIndex][$toIndex] = 0;
        $this->flows[$toIndex][$fromIndex] = 0;
        $this->addResidualNeighbor($fromIndex, $toIndex);
        $this->addResidualNeighbor($toIndex, $fromIndex);
    }

    public function setCapacity(string $from, string $to, int $capacity): void
    {
        [$fromIndex, $toIndex] = $this->getEdgeIndices($from, $to);
        if ($capacity < $this->flows[$fromIndex][$toIndex]) {
            throw new InvalidArgumentException(sprintf(
                'The capacity of the edge from \'%s\' to \'%s\' must not fall below its flow of %d, %d given.',
                $from,
                $to,
                $this->flows[$fromIndex][$toIndex],
                $capacity,
            ));
        }
        $this->capacities[$fromIndex][$toIndex] = $capacity;
    }

    public function getFlow(string $from, string $to): int
    {
        [$fromIndex, $toIndex] = $this->getEdgeIndices($from, $to);

        return $this->flows[$fromIndex][$toIndex];
    }

    /**
     * @return int the flow added by this call
     */
    public function maximizeFlow(string $source, string $sink): int
    {
        if ($source === $sink) {
            throw new InvalidArgumentException(sprintf('Source and sink must differ, both are \'%s\'.', $source));
        }
        if (!isset($this->indexByNodeId[$source]) || !isset($this->indexByNodeId[$sink])) {
            return 0;
        }
        $sourceIndex = $this->indexByNodeId[$source];
        $sinkIndex = $this->indexByNodeId[$sink];

        $addedFlow = 0;
        while (true) {
            $predecessors = $this->findShortestAugmentingPath($sourceIndex, $sinkIndex);
            if ($predecessors === null) {
                return $addedFlow;
            }
            $bottleneck = self::UNLIMITED;
            for ($node = $sinkIndex; $node !== $sourceIndex; $node = $predecessors[$node]) {
                $bottleneck = min($bottleneck, $this->getResidualCapacity($predecessors[$node], $node));
            }
            for ($node = $sinkIndex; $node !== $sourceIndex; $node = $predecessors[$node]) {
                $this->flows[$predecessors[$node]][$node] += $bottleneck;
                $this->flows[$node][$predecessors[$node]] -= $bottleneck;
            }
            $addedFlow += $bottleneck;
        }
    }

    /**
     * @return array<int, int>|null the predecessor of each node on the path, null when the sink is unreachable
     */
    private function findShortestAugmentingPath(int $sourceIndex, int $sinkIndex): ?array
    {
        $predecessors = [$sourceIndex => $sourceIndex];
        $queue = [$sourceIndex];
        for ($head = 0; $head < count($queue) && !isset($predecessors[$sinkIndex]); $head++) {
            $node = $queue[$head];
            foreach ($this->residualNeighbors[$node] as $next) {
                if (!isset($predecessors[$next]) && $this->getResidualCapacity($node, $next) > 0) {
                    $predecessors[$next] = $node;
                    $queue[] = $next;
                }
            }
        }

        return isset($predecessors[$sinkIndex]) ? $predecessors : null;
    }

    private function getResidualCapacity(int $fromIndex, int $toIndex): int
    {
        return ($this->capacities[$fromIndex][$toIndex] ?? 0) - $this->flows[$fromIndex][$toIndex];
    }

    private function getOrAddNode(string $nodeId): int
    {
        if (!isset($this->indexByNodeId[$nodeId])) {
            $this->indexByNodeId[$nodeId] = count($this->indexByNodeId);
            $this->residualNeighbors[] = [];
        }

        return $this->indexByNodeId[$nodeId];
    }

    private function addResidualNeighbor(int $nodeIndex, int $neighborIndex): void
    {
        $this->residualNeighbors[$nodeIndex][] = $neighborIndex;
        sort($this->residualNeighbors[$nodeIndex]);
    }

    /**
     * @return array{int, int}
     */
    private function getEdgeIndices(string $from, string $to): array
    {
        $fromIndex = $this->indexByNodeId[$from] ?? null;
        $toIndex = $this->indexByNodeId[$to] ?? null;
        if ($fromIndex === null || $toIndex === null || !isset($this->capacities[$fromIndex][$toIndex])) {
            throw new InvalidArgumentException(sprintf('There is no edge from \'%s\' to \'%s\'.', $from, $to));
        }

        return [
            $fromIndex,
            $toIndex,
        ];
    }
}
