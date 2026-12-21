<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Single Relay edge: an opaque cursor + the resolved node payload.
 *
 * @template TNode
 */
#[Exclude]
final class Edge
{
    /**
     * @param TNode $node
     */
    public function __construct(
        public readonly mixed $node,
        public readonly string $cursor,
    ) {}
}
