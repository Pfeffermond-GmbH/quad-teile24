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

use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\Node;
use GraphQL\Validator\QueryValidationContext;
use GraphQL\Validator\Rules\QueryDepth;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Measures each fragment once: webonyx re-walks a fragment on every spread, which is exponential in nested spreads.
 */
#[Exclude]
final class FragmentCachingQueryDepth extends QueryDepth
{
    private const NO_NESTED_FIELD = -1;

    /**
     * @var array<string, int>
     */
    private array $relativeFragmentDepths = [];

    /**
     * @var array<string, true>
     */
    private array $fragmentsOnPath = [];

    public function getVisitor(QueryValidationContext $context): array
    {
        $this->relativeFragmentDepths = [];
        $this->fragmentsOnPath = [];

        return parent::getVisitor($context);
    }

    protected function nodeDepth(Node $node, int $depth = 0, int $maxDepth = 0): int
    {
        if (!$node instanceof FragmentSpreadNode) {
            return parent::nodeDepth($node, $depth, $maxDepth);
        }

        $fragment = $this->getFragment($node);
        if ($fragment === null) {
            return $maxDepth;
        }

        $name = $fragment->name->value;
        if (isset($this->fragmentsOnPath[$name])) {
            return $this->maxQueryDepth + 1;
        }

        if (!isset($this->relativeFragmentDepths[$name])) {
            $this->fragmentsOnPath[$name] = true;
            $this->relativeFragmentDepths[$name] = $this->fieldDepth($fragment, 0, self::NO_NESTED_FIELD);
            unset($this->fragmentsOnPath[$name]);
        }

        $relativeDepth = $this->relativeFragmentDepths[$name];
        if ($relativeDepth === self::NO_NESTED_FIELD) {
            return $maxDepth;
        }

        return max($maxDepth, $depth + $relativeDepth);
    }
}
