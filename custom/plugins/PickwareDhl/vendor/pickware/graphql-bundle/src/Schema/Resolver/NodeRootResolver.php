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

use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;
use Pickware\GraphqlBundle\Schema\NodeInterfaceProvider;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Top-level `node(id: ID!): Node` resolver. Decodes the global ID and dispatches to the {@see NodeInterfaceProvider}'s
 * registered per-type fetcher.
 *
 * The field has no static `@requiresScopes` directive because the required scopes depend on the type encoded in the
 * id. Each {@see NodeFetcher} enforces the read scopes of its own type before loading.
 */
#[Exclude]
final readonly class NodeRootResolver
{
    public function __construct(
        private NodeInterfaceProvider $nodeInterfaceProvider,
    ) {}

    /**
     * @param array{id: string} $arguments
     */
    public function __invoke(mixed $rootValue, array $arguments, GraphQLCallerContext $context): ?Entity
    {
        return $this->nodeInterfaceProvider->fetchByGlobalId((string) $arguments['id'], $context);
    }
}
