<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Resolver;

use GraphQL\Type\Definition\Cost;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Webonyx complexity callback that adds a fixed weight on top of the
 * children's complexity.
 *
 * Used for per-resolver cost overrides declared via
 * {@see Cost} on a {@see FieldResolver}'s
 * `resolve()` method.
 closure-to-class refactor:
 * replaces the inline closure previously emitted from
 * {@see EntityTypeBuilder::buildFromBlueprint()}.
 */
#[Exclude]
final readonly class AdditiveCostCalculator
{
    public function __construct(
        private int $complexity,
    ) {}

    public function __invoke(int $childrenComplexity): int
    {
        return $childrenComplexity + $this->complexity;
    }
}
