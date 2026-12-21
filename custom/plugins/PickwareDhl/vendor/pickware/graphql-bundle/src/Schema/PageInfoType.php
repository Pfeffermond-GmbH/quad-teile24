<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Pagination\PageInfo;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Singleton GraphQL `PageInfo` ObjectType (Relay Cursor Connections spec).
 * The field resolvers read public properties on {@see PageInfo} value objects
 * so resolver code never has to construct array payloads by hand.
 */
#[Exclude]
final class PageInfoType
{
    private static ?ObjectType $instance = null;

    private function __construct() {}

    public static function get(): ObjectType
    {
        return self::$instance ??= new ObjectType([
            'name' => 'PageInfo',
            'description' => 'Pagination metadata for a connection.',
            'fields' => [
                'hasNextPage' => [
                    'type' => Type::nonNull(Type::boolean()),
                    'resolve' => static fn(PageInfo $pageInfo): bool => $pageInfo->hasNextPage,
                ],
                'hasPreviousPage' => [
                    'type' => Type::nonNull(Type::boolean()),
                    'resolve' => static fn(PageInfo $pageInfo): bool => $pageInfo->hasPreviousPage,
                ],
                'startCursor' => [
                    'type' => Type::string(),
                    'resolve' => static fn(PageInfo $pageInfo): ?string => $pageInfo->startCursor,
                ],
                'endCursor' => [
                    'type' => Type::string(),
                    'resolve' => static fn(PageInfo $pageInfo): ?string => $pageInfo->endCursor,
                ],
            ],
        ]);
    }

    /**
     * Reset the cached instance. Intended for tests / schema rebuilds in
     * dev mode; production code should not call this.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }
}
