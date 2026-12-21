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

use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for the auto-generated `<entity>(id: ID!): <Entity>`
 * root field.
 *
 * Replaces the inline `static fn(...)`
 * the {@see SchemaBuilder} previously
 * constructed for every exposure. Each instance binds one entity blueprint
 * and its DAL definition on `final readonly` properties so:
 *
 *  - stack traces and profilers identify the resolver by class name + bound
 *    entity instead of an anonymous closure,
 *  - resolver behaviour can be unit-tested by class name (no closure
 *    introspection needed),
 *  - the central scope wrapper at field-registration time still wraps
 *    `__invoke()` the same way it would have wrapped the old closure.
 *
 * Authorization is enforced by the access-scope wrapper around this
 * resolver — there is no per-resolver right gate.
 *
 * The entire eager-load recipe (blueprint defaults + selection-aware
 * association walking) lives in {@see EntityQueryExecutor::fetchOneByGlobalId()}
 * so this resolver shares the exact same load behaviour with the Relay
 * `node(id:)` refetch path and with the post-mutation reload.
 */
#[Exclude]
final readonly class SingleEntityResolver
{
    /**
     * @param EntityDefinition<Entity> $definition
     */
    public function __construct(
        private EntityQueryExecutor $entityQueryExecutor,
        private EntityBlueprint $entity,
        private EntityDefinition $definition,
    ) {}

    /**
     * @param array{id: string} $arguments
     */
    public function __invoke(
        mixed $rootValue,
        array $arguments,
        mixed $context,
        ResolveInfo $resolveInfo,
    ): ?Entity {
        $shopwareContext = ContextResolver::shopwareContextFrom($context);

        return $this->entityQueryExecutor->fetchOneByGlobalId(
            $this->entity,
            $this->definition,
            (string) $arguments['id'],
            $resolveInfo,
            $shopwareContext,
        );
    }
}
