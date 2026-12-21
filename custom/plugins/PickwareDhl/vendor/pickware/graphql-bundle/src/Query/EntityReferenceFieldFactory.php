<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use LogicException;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\GraphqlBundle\Mutation\Input\ArrayOf;
use Pickware\GraphqlBundle\Schema\NodeInterfaceProvider;
use Pickware\GraphqlBundle\Schema\TargetTypeGuard;
use ReflectionNamedType;
use ReflectionProperty;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;

/**
 * Builds the field of a {@see GraphQLOutputObject} property that carries {@see EntityReference}.
 */
class EntityReferenceFieldFactory
{
    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly NodeInterfaceProvider $nodeInterfaceProvider,
        private readonly EntityBlueprintRegistry $entityBlueprintRegistry,
        private readonly EntityQueryExecutor $entityQueryExecutor,
        private readonly TargetTypeGuard $targetTypeGuard,
    ) {}

    /**
     * Called while the schema materialises its types, after every entity type is registered.
     *
     * @return array<string, mixed>
     */
    public function fieldFor(ReflectionProperty $property, EntityReference $reference): array
    {
        $type = $property->getType();
        $isList = $type instanceof ReflectionNamedType && $type->getName() === 'array'
            && ($property->getAttributes(ArrayOf::class)[0] ?? null)?->newInstance()->itemClass === 'string';
        $isSingle = $type instanceof ReflectionNamedType && $type->getName() === 'string';
        if (!$isList && !$isSingle) {
            throw new LogicException(sprintf(
                'Property %s::$%s carries #[EntityReference], so it has to hold a DAL id as `string` or a list of them '
                . 'as `array` with #[ArrayOf(\'string\')].',
                $property->class,
                $property->name,
            ));
        }

        $definition = $this->definitionInstanceRegistry->get($reference->definitionClass);
        $entityName = $definition->getEntityName();
        $entityType = $this->nodeInterfaceProvider->typeForEntityName($entityName);
        $blueprint = $this->entityBlueprintRegistry->forEntityName($entityName);
        if ($entityType === null || $blueprint === null) {
            throw new LogicException(sprintf(
                'Property %s::$%s references the entity "%s", which no EntityExposure publishes in this schema.',
                $property->class,
                $property->name,
                $entityName,
            ));
        }

        $executor = $this->entityQueryExecutor;
        $loader = new EntityReferenceLoader(
            static fn(array $ids, ResolveInfo $resolveInfo, Context $context): array => $executor->fetchManyByPrimaryKeys(
                $blueprint,
                $definition,
                $ids,
                $resolveInfo,
                $context,
            ),
        );
        $name = $property->name;
        $fieldDefinition = $isList ? [
            'type' => Type::listOf(Type::nonNull($entityType)),
            'resolve' => static fn(object $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): mixed => $loader->loadMany(
                array_values($source->{$name}),
                $resolveInfo,
                ContextResolver::shopwareContextFrom($context),
            ),
        ] : [
            'type' => $entityType,
            'resolve' => static fn(object $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): mixed => $loader->loadOne(
                $source->{$name},
                $resolveInfo,
                ContextResolver::shopwareContextFrom($context),
            ),
        ];

        return $this->targetTypeGuard->guard($fieldDefinition, $entityName);
    }
}
