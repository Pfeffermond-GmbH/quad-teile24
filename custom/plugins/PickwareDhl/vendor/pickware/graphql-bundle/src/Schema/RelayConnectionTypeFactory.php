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
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\GraphqlBundle\Pagination\ConnectionResult;
use Pickware\GraphqlBundle\Pagination\Edge;

/**
 * Builds the `<NodeName>Edge` and `<NodeName>Connection` ObjectTypes for a
 * given node ObjectType, following the Relay Cursor Connections spec
 * The factory caches both types per node-type-name so multiple
 * exposures referencing the same node share a single GraphQL type
 * instance — required by webonyx since type identity is by name.
 */
final class RelayConnectionTypeFactory
{
    /**
     * @var array<string, ObjectType>
     */
    private array $edgeTypes = [];

    /**
     * @var array<string, ObjectType>
     */
    private array $connectionTypes = [];

    public function __construct(
        private readonly GraphQLTypeNameResolver $nameResolver,
    ) {}

    public function edgeFor(ObjectType $nodeType): ObjectType
    {
        $nodeName = $nodeType->name();

        return $this->edgeTypes[$nodeName] ??= new ObjectType([
            FeatureFlagDirective::CONFIG_KEY => FeatureFlagDirective::findFeatureFlagInTypeConfig($nodeType->config),
            'name' => $this->nameResolver->edgeName($nodeName),
            'description' => sprintf('An edge in a `%s` connection.', $nodeName),
            'fields' => [
                'cursor' => [
                    'type' => Type::nonNull(Type::string()),
                    'resolve' => static fn(Edge $edge): string => $edge->cursor,
                ],
                'node' => [
                    'type' => Type::nonNull($nodeType),
                    'resolve' => static fn(Edge $edge): mixed => $edge->node,
                ],
            ],
        ]);
    }

    public function connectionFor(ObjectType $nodeType): ObjectType
    {
        $nodeName = $nodeType->name();
        if (isset($this->connectionTypes[$nodeName])) {
            return $this->connectionTypes[$nodeName];
        }

        $edgeType = $this->edgeFor($nodeType);

        $connectionType = new ObjectType([
            FeatureFlagDirective::CONFIG_KEY => FeatureFlagDirective::findFeatureFlagInTypeConfig($nodeType->config),
            'name' => $this->nameResolver->connectionName($nodeName),
            'description' => sprintf('A paginated list of `%s`.', $nodeName),
            'fields' => [
                'edges' => [
                    'type' => Type::nonNull(Type::listOf(Type::nonNull($edgeType))),
                    'resolve' => static fn(ConnectionResult $result): array => $result->edges,
                ],
                'pageInfo' => [
                    'type' => Type::nonNull(PageInfoType::get()),
                    'resolve' => static fn(ConnectionResult $result) => $result->pageInfo,
                ],
            ],
        ]);

        $this->connectionTypes[$nodeName] = $connectionType;

        return $connectionType;
    }

    /**
     * Drop the per-build type cache. The cached Edge/Connection types
     * close over the node ObjectType (and therefore the shared `Node`
     * interface) of the build that created them, so reusing them across
     * a rebuild would mix types from two builds into one schema and
     * trip webonyx's unique-named-types validation.
     */
    public function reset(): void
    {
        $this->edgeTypes = [];
        $this->connectionTypes = [];
    }
}
