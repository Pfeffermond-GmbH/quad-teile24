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

use Closure;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Owns the singleton Relay `Node` interface and the registry that powers
 * the unified `node(id: ID!): Node` root field.
 *
 * Two responsibilities:
 *
 * 1. Expose the `Node` {@see InterfaceType} once, so every entity
 *    {@see MutableObjectType} can reference the same instance via its
 *    `interfaces` config — referencing two distinct `InterfaceType`s
 *    with the same name would make webonyx's schema validator throw.
 * 2. Dispatch a decoded {@see GlobalId} back to the correct DAL
 *    repository through a per-entity fetch closure registered by the
 *    {@see SchemaBuilder} while it is iterating exposures.
 */
// Not declared `final` so resolver unit tests can mock the dispatch step
// without booting a fully-wired schema.
class NodeInterfaceProvider
{
    /**
     * @var array<string, MutableObjectType> Map of DAL entity name
     *      (e.g. `product`) to the generated entity object type. Used by
     *      `resolveType()` to map an `Entity` instance (which only knows
     *      its DAL alias) back to the correct GraphQL ObjectType.
     */
    private array $typesByEntityName = [];

    /**
     * @var array<string, Closure(string $internalId, GraphQLCallerContext $context): ?Entity>
     */
    private array $fetchersByGraphQLName = [];

    private ?InterfaceType $interface = null;

    public function interface(): InterfaceType
    {
        return $this->interface ??= new InterfaceType([
            'name' => 'Node',
            'description' => 'Any entity that can be loaded by its global id through the `node(id: ID!)` query.',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::id()),
                    'description' => 'Global identifier for this entity.',
                ],
            ],
            'resolveType' => function(mixed $value): ?MutableObjectType {
                if (!$value instanceof Entity) {
                    return null;
                }

                return $this->typesByEntityName[$value->getApiAlias()] ?? null;
            },
        ]);
    }

    /**
     * @param callable(string $internalId, GraphQLCallerContext $context): ?Entity $fetchById
     */
    public function register(
        string $graphQLTypeName,
        string $dalEntityName,
        MutableObjectType $type,
        callable $fetchById,
    ): void {
        $this->typesByEntityName[$dalEntityName] = $type;
        $this->fetchersByGraphQLName[$graphQLTypeName] = Closure::fromCallable($fetchById);
    }

    /**
     * Returns the registered GraphQL ObjectType for a DAL entity name (e.g.
     * `product` → `Product`), or `null` if the entity is not exposed.
     *
     * Used by association field mapping: when the parent type embeds a field
     * pointing at another DAL entity, the association mapper looks the target
     * type up here. The lookup happens lazily inside the field's `type`
     * callback, so the order in which exposures are registered does not
     * matter — by the time webonyx walks the schema, every exposure has been
     * iterated and registered.
     */
    public function typeForEntityName(string $dalEntityName): ?MutableObjectType
    {
        return $this->typesByEntityName[$dalEntityName] ?? null;
    }

    public function fetchByGlobalId(string $globalId, GraphQLCallerContext $context): ?Entity
    {
        $decoded = GlobalId::decode($globalId);
        $fetcher = $this->fetchersByGraphQLName[$decoded['typeName']] ?? null;
        if ($fetcher === null) {
            return null;
        }

        return $fetcher($decoded['id'], $context);
    }

    /**
     * Reset the registry. Used by tests that build several schemas in the
     * same process; production code never calls this.
     */
    public function reset(): void
    {
        $this->typesByEntityName = [];
        $this->fetchersByGraphQLName = [];
        $this->interface = null;
    }
}
