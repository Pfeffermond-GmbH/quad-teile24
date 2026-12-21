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
 * Plain payload returned by every Connection resolver: the materialized list
 * of {@see Edge}s plus the {@see PageInfo} the client needs to paginate.
 *
 * `totalCount` is intentionally absent in v1 so callers
 * cannot trigger a `COUNT(*)` through the public schema surface.
 *
 * @template TNode
 */
#[Exclude]
final class ConnectionResult
{
    /**
     * @param list<Edge<TNode>> $edges
     */
    public function __construct(
        public readonly array $edges,
        public readonly PageInfo $pageInfo,
    ) {}

    /**
     * @return self<TNode>
     */
    public static function empty(): self
    {
        return new self([], PageInfo::empty());
    }
}
