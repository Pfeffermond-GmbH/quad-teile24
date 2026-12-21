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

use GraphQL\Validator\Rules\QueryComplexity;
use GraphQL\Validator\Rules\ValidationRule;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-request cost-and-depth bundle handed to the request controller so it
 * can:
 *
 * 1. forward the configured validation rules (defaults + complexity +
 *    depth + optional introspection toggle) into webonyx;
 * 2. read the computed complexity off the same {@see QueryComplexity}
 *    instance after validation, without having to re-walk the AST a
 *    second time, and surface it via `extensions.cost`.
 *
 * The maxima are also carried so the response can mirror them back —
 * useful for clients that want to display "you used 134 of 10000".
 */
#[Exclude]
final readonly class RequestCostMetrics
{
    /**
     * @param list<ValidationRule> $rules
     */
    public function __construct(
        public array $rules,
        public QueryComplexity $complexityRule,
        public int $maxComplexity,
        public int $maxDepth,
    ) {}
}
