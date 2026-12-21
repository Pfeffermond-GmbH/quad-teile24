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

use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Cache\AssociationBlueprint;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\GraphqlBundle\Filter\EntityFilterInputTypeFactory;
use Pickware\GraphqlBundle\Filter\FilterInputToCriteriaTranslator;
use Pickware\GraphqlBundle\Pagination\ConnectionPageRequest;
use Pickware\GraphqlBundle\Pagination\KeysetConnectionExecutor;
use Pickware\GraphqlBundle\Schema\Resolver\NestedConnectionComplexityCalculator;
use Pickware\GraphqlBundle\Schema\Resolver\NestedConnectionResolver;
use Pickware\GraphqlBundle\Schema\Resolver\ParentAssociationResolver;
use Pickware\GraphqlBundle\Schema\Resolver\ToOneAssociationResolver;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Translates a precomputed {@see AssociationBlueprint} into the GraphQL
 * field config that exposes it.
 *
 * The mapper is intentionally narrow:
 *
 * - **To-one** associations become a single nullable field whose
 *   GraphQL type is the target entity's `MutableObjectType` looked up
 *   via {@see NodeInterfaceProvider::typeForEntityName()}. The resolver
 *   simply reads the hydrated DAL property — assuming
 *   {@see ResolveInfoToCriteria} added the association path to the
 *   parent query's `Criteria`.
 * - **To-many** associations become a Relay Connection wrapping the
 *   target entity's type. nested pagination runs server-side
 *   through {@see NestedConnectionResolver}: the resolver issues an
 *   independent keyset query against the target entity restricted by
 *   the parent's id, instead of paginating an already-hydrated
 *   collection client-side.
 *
 * Returns `null` whenever the association cannot be exposed (target
 * entity not registered as an exposure → its type is unknown). The
 * caller treats `null` as "skip".
 */
// Not `final`: a tiny mock subclass is convenient in
// {@see EntityTypeBuilderTest} where associations are not exercised.
class AssociationFieldMapper
{
    public function __construct(
        private readonly NodeInterfaceProvider $nodeInterfaceProvider,
        private readonly RelayConnectionTypeFactory $connectionTypeFactory,
        private readonly KeysetConnectionExecutor $keysetConnectionExecutor,
        private readonly FilterInputToCriteriaTranslator $filterTranslator,
        private readonly EntityBlueprintRegistry $entityBlueprintRegistry,
        private readonly EntityFilterInputTypeFactory $filterInputTypeFactory,
        private readonly EntityQueryExecutor $entityQueryExecutor,
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly ResolveInfoToCriteria $resolveInfoToCriteria,
        private readonly TargetTypeGuard $targetTypeGuard,
    ) {}

    /**
     * @return array{name: string, definition: array<string, mixed>}|null
     */
    public function fromBlueprint(AssociationBlueprint $association): ?array
    {
        // Eagerly look up the target type. The mapper is invoked inside the
        // owning type's deferred `fields` callback, so by the time we get
        // here every exposure has already registered its type with the
        // {@see NodeInterfaceProvider}. A missing target therefore means the
        // referenced entity is not exposed at all — skip the field entirely
        // so webonyx does not see a `type` callback that returns `null`
        // (which would crash with `TypeError: ::resolveType()`).
        $targetType = $this->nodeInterfaceProvider->typeForEntityName($association->targetEntityName);
        if ($targetType === null) {
            return null;
        }

        if ($association->toMany) {
            $definition = $this->toManyFieldDefinition($targetType, $association);
        } elseif ($association->isParent) {
            $definition = $this->parentFieldDefinition($targetType, $association);
        } else {
            $definition = $this->toOneFieldDefinition($targetType, $association->dalPropertyName);
        }

        return [
            'name' => $association->graphqlName,
            'definition' => $this->targetTypeGuard->guard($definition, $association->targetEntityName),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toOneFieldDefinition(MutableObjectType $targetType, string $propertyName): array
    {
        return [
            'type' => $targetType,
            'resolve' => new ToOneAssociationResolver($propertyName),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function parentFieldDefinition(MutableObjectType $targetType, AssociationBlueprint $association): array
    {
        return [
            'type' => $targetType,
            'resolve' => new ParentAssociationResolver(
                entityQueryExecutor: $this->entityQueryExecutor,
                entityBlueprintRegistry: $this->entityBlueprintRegistry,
                definitionInstanceRegistry: $this->definitionInstanceRegistry,
                association: $association,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toManyFieldDefinition(
        MutableObjectType $targetType,
        AssociationBlueprint $association,
    ): array {
        $connectionType = $this->connectionTypeFactory->connectionFor($targetType);

        $args = [
            'first' => [
                'type' => Type::int(),
                'defaultValue' => ConnectionPageRequest::DEFAULT_PAGE_SIZE,
            ],
            'after' => ['type' => Type::string()],
        ];

        $targetBlueprint = $this->entityBlueprintRegistry->forEntityName($association->targetEntityName);
        if ($targetBlueprint !== null) {
            $filterInputType = $this->filterInputTypeFactory->build($targetBlueprint);
            if ($filterInputType !== null) {
                $args['filter'] = ['type' => $filterInputType];
            }
        }

        return [
            'type' => $connectionType,
            'args' => $args,
            'complexity' => new NestedConnectionComplexityCalculator(),
            'resolve' => new NestedConnectionResolver(
                keysetConnectionExecutor: $this->keysetConnectionExecutor,
                filterTranslator: $this->filterTranslator,
                entityBlueprintRegistry: $this->entityBlueprintRegistry,
                definitionInstanceRegistry: $this->definitionInstanceRegistry,
                resolveInfoToCriteria: $this->resolveInfoToCriteria,
                association: $association,
            ),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function addedToOneAssociationFieldDefinition(string $targetEntityName, callable $resolve): ?array
    {
        $targetType = $this->nodeInterfaceProvider->typeForEntityName($targetEntityName);
        if ($targetType === null) {
            return null;
        }

        return $this->targetTypeGuard->guard(
            [
                'type' => $targetType,
                'resolve' => $resolve,
            ],
            $targetEntityName,
        );
    }

    /**
     * Builds the field config for an added (non-DAL-association) to-many
     * Relay Connection pointing at the entity named `$targetEntityName`,
     * resolved by the supplied invoker. Returns `null` when the target
     * entity has no registered exposure (its type is unknown), so the
     * caller skips the field — mirroring {@see fromBlueprint()}.
     *
     * No `filter` argument is offered: an added connection is backed by a
     * custom resolver, not the auto-generated DAL filter pipeline.
     *
     * @return array<string, mixed>|null
     */
    public function addedConnectionFieldDefinition(string $targetEntityName, callable $resolve): ?array
    {
        $targetType = $this->nodeInterfaceProvider->typeForEntityName($targetEntityName);
        if ($targetType === null) {
            return null;
        }

        return $this->targetTypeGuard->guard(
            [
                'type' => $this->connectionTypeFactory->connectionFor($targetType),
                'args' => [
                    'first' => [
                        'type' => Type::int(),
                        'defaultValue' => ConnectionPageRequest::DEFAULT_PAGE_SIZE,
                    ],
                    'after' => ['type' => Type::string()],
                ],
                'complexity' => new NestedConnectionComplexityCalculator(),
                'resolve' => $resolve,
            ],
            $targetEntityName,
        );
    }
}
