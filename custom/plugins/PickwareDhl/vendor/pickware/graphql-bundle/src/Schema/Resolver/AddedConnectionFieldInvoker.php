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

use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Exposure\AddedConnectionFieldResolver;
use Pickware\GraphqlBundle\Pagination\ConnectionResult;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Adapts an {@see AddedConnectionFieldResolver} to the webonyx `resolveFn`
 * signature, unwrapping the request-scoped GraphQL execution context to a
 * plain Shopware {@see Context}. Mirrors
 * {@see FieldOverrideInvoker} for connection-typed added fields.
 */
#[Exclude]
final readonly class AddedConnectionFieldInvoker
{
    public function __construct(
        private AddedConnectionFieldResolver $resolver,
    ) {}

    /**
     * @param array<string, mixed> $arguments
     *
     * @return ConnectionResult<Entity>
     */
    public function __invoke(mixed $rootValue, array $arguments, mixed $context): ConnectionResult
    {
        if (!$rootValue instanceof Entity) {
            return ConnectionResult::empty();
        }

        return $this->resolver->resolve($rootValue, $arguments, ContextResolver::shopwareContextFrom($context));
    }
}
