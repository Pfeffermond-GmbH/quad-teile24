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

use BackedEnum;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\NullableType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Utils\TypeInfo;
use LogicException;
use Pickware\GraphqlBundle\Mutation\Input\ArrayOf;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLId;
use Pickware\GraphqlBundle\Pagination\PageInfo;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\Documentation\StrictDescriptionAuthoring;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use Pickware\GraphqlBundle\Schema\PageInfoType;
use Pickware\GraphqlBundle\Schema\ScalarTypeTranslator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Builds and memoises one GraphQL {@see ObjectType} per {@see GraphQLOutputObject} class, so that every query
 * returning the same DTO class shares the same type instance.
 */
final class OutputObjectTypeRegistry
{
    private const ID_FIELD_ERROR = '%s: a type without an entity has no field "id", because Relay stores every object with '
        . 'an "id" under that value, whatever its type. Name an identifier "key", and reference an entity with '
        . '#[EntityReference] on a field named after the entity.';

    /** @var array<class-string<GraphQLOutputObject>, ObjectType> */
    private array $typesByClass = [];

    /** @var array<string, class-string<GraphQLOutputObject>> */
    private array $classesByGraphqlName = [];

    /** @var array<class-string<GraphQLOutputObject>, array<string, array<string, mixed>>> */
    private array $extensionFieldsByClass = [];

    /** @var array<string, NamedType&Type> */
    private array $exposureTypesByName = [];

    public function __construct(
        private readonly ScalarTypeTranslator $scalarTypeTranslator,
        private readonly EnumTypeRegistry $enumTypeRegistry,
        private readonly EntityReferenceFieldFactory $entityReferenceFieldFactory,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
    ) {}

    /**
     * Clears the per-build type cache; webonyx rejects a schema that holds a type instance of a previous build next
     * to a fresh one of the same name.
     */
    public function reset(): void
    {
        $this->typesByClass = [];
        $this->classesByGraphqlName = [];
        $this->extensionFieldsByClass = [];
        $this->exposureTypesByName = [];
    }

    /**
     * Webonyx only reports a type name used twice, not which output object took the name of an exposure's type.
     */
    public function reserveNamesOfTypesReachableFrom(ObjectType $exposureRootType): void
    {
        TypeInfo::extractTypes($exposureRootType, $this->exposureTypesByName);
    }

    /**
     * Adds a field that a {@see QueryController} computes for the type, next to the fields of its properties. Called
     * before the schema materialises its types.
     *
     * @param class-string<GraphQLOutputObject> $outputClass
     * @param array<string, mixed> $definition
     */
    public function extend(string $outputClass, string $fieldName, array $definition): void
    {
        if ($fieldName === 'id') {
            throw new LogicException(sprintf(self::ID_FIELD_ERROR, sprintf('The #[Field] "id" of %s', $outputClass)));
        }
        $isProperty = property_exists($outputClass, $fieldName) && (new ReflectionProperty($outputClass, $fieldName))->isPublic();
        if ($isProperty || isset($this->extensionFieldsByClass[$outputClass][$fieldName])) {
            throw new LogicException(sprintf(
                'The output type of %s already has a field "%s", so no #[Field] can add another one of that name.',
                $outputClass,
                $fieldName,
            ));
        }
        $this->extensionFieldsByClass[$outputClass][$fieldName] = $definition;
    }

    /**
     * @param class-string<GraphQLOutputObject> $outputClass
     */
    public function get(string $outputClass): ObjectType
    {
        if (isset($this->typesByClass[$outputClass])) {
            return $this->typesByClass[$outputClass];
        }

        $reflection = new ReflectionClass($outputClass);
        $graphqlName = $reflection->getShortName();
        if (isset($this->exposureTypesByName[$graphqlName])) {
            throw new LogicException(sprintf(
                'GraphQLOutputObject %s produces the GraphQL type name "%s", which a type of the entity exposures '
                . 'already has. Rename the PHP class.',
                $outputClass,
                $graphqlName,
            ));
        }
        if (isset($this->classesByGraphqlName[$graphqlName])) {
            throw new LogicException(sprintf(
                'GraphQLOutputObject name collision: "%s" and "%s" both produce the GraphQL type name "%s". '
                . 'Rename one of the PHP classes so the unqualified short names diverge.',
                $this->classesByGraphqlName[$graphqlName],
                $outputClass,
                $graphqlName,
            ));
        }
        $this->classesByGraphqlName[$graphqlName] = $outputClass;

        $classDescription = StrictDescriptionAuthoring::resolve(
            $reflection,
            sprintf('Output type "%s" (%s)', $graphqlName, $outputClass),
            'class',
            $this->documentationFindings,
        );

        $properties = array_values(array_filter(
            $reflection->getProperties(ReflectionProperty::IS_PUBLIC),
            static fn(ReflectionProperty $property): bool => !$property->isStatic(),
        ));
        if ($properties === []) {
            throw new LogicException(sprintf(
                'GraphQLOutputObject "%s" must declare at least one public property, which become the fields of its GraphQL type.',
                $outputClass,
            ));
        }
        $fieldDescriptions = [];
        foreach ($properties as $property) {
            if ($property->name === 'id') {
                throw new LogicException(sprintf(self::ID_FIELD_ERROR, sprintf('GraphQLOutputObject %s', $outputClass)));
            }
            $fieldDescriptions[$property->name] = StrictDescriptionAuthoring::resolve(
                $property,
                sprintf('Output type "%s" field "%s" (%s::$%s)', $graphqlName, $property->name, $outputClass, $property->name),
                'property',
                $this->documentationFindings,
            );
        }

        $config = [
            'name' => $graphqlName,
            // Field types stay lazy so DTOs that reference each other can short-circuit through `typesByClass`.
            'fields' => function() use ($outputClass, $properties, $fieldDescriptions): array {
                $fields = [];
                foreach ($properties as $property) {
                    $name = $property->name;
                    $entityReference = ($property->getAttributes(EntityReference::class)[0] ?? null)?->newInstance();
                    $fields[$name] = $entityReference !== null ? $this->entityReferenceFieldFactory->fieldFor($property, $entityReference) : [
                        'type' => $this->typeOf($property),
                        'resolve' => static fn(object $source): mixed => $source->{$name},
                    ];
                    if ($fieldDescriptions[$name] !== null) {
                        $fields[$name]['description'] = $fieldDescriptions[$name];
                    }
                }

                return [
                    ...$fields,
                    ...$this->extensionFieldsByClass[$outputClass] ?? [],
                ];
            },
        ];
        if ($classDescription !== null) {
            $config['description'] = $classDescription;
        }

        $type = new ObjectType($config);
        $this->typesByClass[$outputClass] = $type;

        return $type;
    }

    /**
     * The GraphQL type of a property, or of the return value of a method that computes a field.
     */
    public function typeOf(ReflectionProperty|ReflectionMethod $member): Type
    {
        $type = $member instanceof ReflectionProperty ? $member->getType() : $member->getReturnType();
        $graphqlType = null;
        if ($type instanceof ReflectionNamedType) {
            $phpType = $type->getName() === 'self' ? $member->getDeclaringClass()->getName() : $type->getName();
            $graphqlType = $phpType === 'array' ? $this->listTypeOf($member) : $this->typeForPhpType($phpType, $member);
        }
        if (!$graphqlType instanceof NullableType) {
            throw new LogicException(sprintf(
                '%s %s::%s declares an unsupported type. Supported types are string, int, float, bool, '
                . '\\DateTimeInterface, backed enums, PageInfo, GraphQLOutputObject implementations and arrays of these that '
                . 'carry #[ArrayOf].',
                $member instanceof ReflectionProperty ? 'Property' : 'Method',
                $member->class,
                $member instanceof ReflectionProperty ? '$' . $member->name : $member->name . '()',
            ));
        }

        return $type->allowsNull() ? $graphqlType : Type::nonNull($graphqlType);
    }

    private function listTypeOf(ReflectionProperty|ReflectionMethod $member): ?Type
    {
        $arrayOf = $member->getAttributes(ArrayOf::class)[0] ?? null;
        if ($arrayOf === null) {
            return null;
        }
        $itemType = $this->typeForPhpType($arrayOf->newInstance()->itemClass, $member);

        return $itemType instanceof NullableType ? Type::listOf(Type::nonNull($itemType)) : null;
    }

    private function typeForPhpType(string $phpType, ReflectionProperty|ReflectionMethod $member): ?Type
    {
        if (is_subclass_of($phpType, GraphQLOutputObject::class)) {
            return $this->get($phpType);
        }
        if ($phpType === PageInfo::class) {
            return PageInfoType::get();
        }
        if (is_subclass_of($phpType, BackedEnum::class)) {
            return $this->enumTypeRegistry->for($phpType);
        }
        if ($phpType === 'string' && $member->getAttributes(GraphQLId::class) !== []) {
            return Type::id();
        }

        return $this->scalarTypeTranslator->byPhpType($phpType);
    }
}
