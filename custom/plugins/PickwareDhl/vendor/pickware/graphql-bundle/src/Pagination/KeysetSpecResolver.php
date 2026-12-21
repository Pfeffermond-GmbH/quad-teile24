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

use Pickware\GraphqlBundle\Exposure\KeysetColumn;
use Pickware\GraphqlBundle\Exposure\KeysetDirection;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;

/**
 * Picks the effective {@see KeysetSpec} for one entity exposure.
 *
 * Resolution order, in priority:
 *  1. The exposure-declared `keysetSort()` (when not null).
 *  2. The implicit default `createdAt DESC, id ASC` if and only if both
 *     `createdAt` and `id` exist as DAL properties on the underlying
 *     entity definition. The check is against DAL, not the GraphQL
 *     surface — keyset fields need not be exposed in GraphQL.
 *
 * If neither applies, callers must treat the exposure as having no
 * usable keyset spec and fail at compile time. There is no
 * offset-pagination fallback by design.
 */
final readonly class KeysetSpecResolver
{
    /**
     * @param list<string> $availableDalPropertyNames property names that
     *     actually exist on the entity definition (not just the exposed
     *     scalar field set)
     */
    public function resolve(array $availableDalPropertyNames, ?KeysetSpec $declaredSpec): ?KeysetSpec
    {
        if ($declaredSpec !== null) {
            return $declaredSpec;
        }

        $available = array_flip($availableDalPropertyNames);
        if (!isset($available['createdAt'], $available['id'])) {
            return null;
        }

        return new KeysetSpec([
            new KeysetColumn('createdAt', KeysetDirection::Desc),
            new KeysetColumn('id', KeysetDirection::Asc),
        ]);
    }
}
