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
 * Plain data carrier for the Relay `PageInfo` payload that backs every auto-
 * generated Connection. Construction and field semantics follow the Relay
 * Cursor Connections spec; encoding to a webonyx `ObjectType` happens in the
 * schema layer.
 */
#[Exclude]
final class PageInfo
{
    public function __construct(
        public readonly bool $hasNextPage,
        public readonly bool $hasPreviousPage,
        public readonly ?string $startCursor,
        public readonly ?string $endCursor,
    ) {}

    public static function empty(): self
    {
        return new self(false, false, null, null);
    }
}
