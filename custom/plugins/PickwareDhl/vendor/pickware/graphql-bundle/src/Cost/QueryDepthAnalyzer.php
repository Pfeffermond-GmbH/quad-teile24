<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cost;

use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentDefinitionNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\AST\SelectionSetNode;
use GraphQL\Validator\Rules\QueryDepth;

/**
 * Computes the maximum field-nesting depth of a GraphQL operation.
 *
 * Mirrors the depth definition used by webonyx's {@see QueryDepth}
 * validation rule (depth = nesting level of the deepest field that
 * itself owns a selection set). Inline fragments are transparent;
 * fragment spreads recurse through the document's named fragments.
 */
final class QueryDepthAnalyzer
{
    public function analyze(DocumentNode $document, ?string $operationName): int
    {
        $operation = $this->findOperation($document, $operationName);
        if ($operation === null) {
            return 0;
        }

        return $this->fieldDepth($operation, 0, 0, $this->collectFragments($document), []);
    }

    private function findOperation(DocumentNode $document, ?string $operationName): ?OperationDefinitionNode
    {
        $first = null;
        foreach ($document->definitions as $definition) {
            if (!$definition instanceof OperationDefinitionNode) {
                continue;
            }
            if ($operationName === null || $operationName === '') {
                if ($first !== null) {
                    return null;
                }
                $first = $definition;

                continue;
            }
            $name = $definition->name?->value;
            if ($name === $operationName) {
                return $definition;
            }
        }

        return $first;
    }

    /**
     * @return array<string, FragmentDefinitionNode>
     */
    private function collectFragments(DocumentNode $document): array
    {
        $fragments = [];
        foreach ($document->definitions as $definition) {
            if ($definition instanceof FragmentDefinitionNode) {
                $fragments[$definition->name->value] = $definition;
            }
        }

        return $fragments;
    }

    /**
     * @param array<string, FragmentDefinitionNode> $fragments
     * @param array<string, true> $activeFragments names already on the recursion stack — used to break fragment cycles
     */
    private function fieldDepth(Node $node, int $depth, int $maxDepth, array $fragments, array $activeFragments): int
    {
        if (!isset($node->selectionSet) || !$node->selectionSet instanceof SelectionSetNode) {
            return $maxDepth;
        }

        foreach ($node->selectionSet->selections as $selection) {
            $maxDepth = $this->nodeDepth($selection, $depth, $maxDepth, $fragments, $activeFragments);
        }

        return $maxDepth;
    }

    /**
     * @param array<string, FragmentDefinitionNode> $fragments
     * @param array<string, true> $activeFragments
     */
    private function nodeDepth(Node $node, int $depth, int $maxDepth, array $fragments, array $activeFragments): int
    {
        if ($node instanceof FieldNode) {
            if ($node->selectionSet === null) {
                return $maxDepth;
            }
            if ($depth > $maxDepth) {
                $maxDepth = $depth;
            }

            return $this->fieldDepth($node, $depth + 1, $maxDepth, $fragments, $activeFragments);
        }

        if ($node instanceof InlineFragmentNode) {
            return $this->fieldDepth($node, $depth, $maxDepth, $fragments, $activeFragments);
        }

        if ($node instanceof FragmentSpreadNode) {
            $name = $node->name->value;
            if (isset($activeFragments[$name])) {
                return $maxDepth;
            }
            $fragment = $fragments[$name] ?? null;
            if ($fragment === null) {
                return $maxDepth;
            }
            $activeFragments[$name] = true;

            return $this->fieldDepth($fragment, $depth, $maxDepth, $fragments, $activeFragments);
        }

        return $maxDepth;
    }
}
