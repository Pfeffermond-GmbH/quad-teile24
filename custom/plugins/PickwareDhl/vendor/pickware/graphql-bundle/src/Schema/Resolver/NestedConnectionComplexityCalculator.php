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

use Pickware\GraphqlBundle\Pagination\ConnectionPageRequest;
use Pickware\GraphqlBundle\Schema\AssociationFieldMapper;
use Pickware\GraphqlBundle\Schema\FieldComplexity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Webonyx complexity callback for an auto-generated to-many association
 * field.
 *
 * Mirrors the cost formula used for root list fields: the association
 * still materialises one node per row, so worst-case cost is
 * `(children + 1) * page size`. Honours the client's actual `first`
 * argument (clamped to >= 1) so deeply selected nested pages get a
 * realistic score.
 *
 * Replaces the inline closure
 * previously emitted from
 * {@see AssociationFieldMapper::toManyFieldDefinition()}.
 */
#[Exclude]
final readonly class NestedConnectionComplexityCalculator
{
    /**
     * @param array<string, mixed> $arguments
     */
    public function __invoke(int $childrenComplexity, array $arguments): int
    {
        $first = isset($arguments['first']) ? max(1, (int) $arguments['first']) : ConnectionPageRequest::DEFAULT_PAGE_SIZE;

        return FieldComplexity::multiply(FieldComplexity::add($childrenComplexity, 1), $first);
    }
}
