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

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessCapability;
use Pickware\GraphqlBundle\AccessScope\ScopeAuthorizationService;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;
use Pickware\GraphqlBundle\Schema\NodeInterfaceProvider;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-type fetcher registered with {@see NodeInterfaceProvider} so the unified `node(id:)` Relay refetch root can
 * dispatch to the right entity type.
 *
 * The selection set is not available at this point — webonyx resolves `node(id:)` selections behind inline fragments
 * per concrete type, *after* the repository call. The fetcher therefore passes `null` for the `ResolveInfo` argument,
 * which makes the shared {@see EntityQueryExecutor::fetchOneByPrimaryKey()} apply only the exposure-declared
 * eager-load defaults.
 */
#[Exclude]
final readonly class NodeFetcher
{
    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<GraphQLAccessCapability> $readCapabilities
     */
    public function __construct(
        private EntityQueryExecutor $entityQueryExecutor,
        private ScopeAuthorizationService $scopeAuthorizationService,
        private EntityBlueprint $entity,
        private EntityDefinition $definition,
        private array $readCapabilities,
    ) {}

    public function __invoke(string $internalId, GraphQLCallerContext $context): ?Entity
    {
        // Checked before loading so that a caller without the scope cannot tell whether the id exists.
        $this->scopeAuthorizationService->ensureAnyOf($context, $this->readCapabilities);

        return $this->entityQueryExecutor->fetchOneByPrimaryKey(
            $this->entity,
            $this->definition,
            $internalId,
            null,
            $context->shopwareContext,
        );
    }
}
