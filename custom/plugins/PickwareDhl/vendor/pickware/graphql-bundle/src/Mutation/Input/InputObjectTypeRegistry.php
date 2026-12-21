<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation\Input;

use BackedEnum;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\Type;
use LogicException;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\Documentation\StrictDescriptionAuthoring;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use Pickware\GraphqlBundle\Schema\ScalarTypeTranslator;
use Pickware\GraphqlBundle\Schema\SensitiveInput;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * Builds and caches GraphQL `InputObjectType`s for PHP DTO classes that
 * implement {@see GraphQLInputObject}.
 *
 * The registry is the single source of truth for input-object identity
 * inside one schema build: every mutation parameter that references the
 * same DTO class shares the same `InputObjectType` instance, so webonyx
 * sees one input type per logical shape and the SDL output stays stable.
 *
 * The GraphQL type name is the unqualified PHP class name. Two DTO
 * classes producing the same short name from different namespaces are
 * a collision and the registry throws — the alternative would be silent
 * shadowing in the SDL.
 *
 * The registry also hydrates the parsed-input value back into the DTO
 * via {@see hydrate()}, walking nested input objects and `#[ArrayOf]`
 * lists recursively. The hydrated value is what the framework hands to
 * the mutation controller method.
 */
final class InputObjectTypeRegistry
{
    /** @var array<class-string, InputObjectType> */
    private array $typesByClass = [];

    /** @var array<string, class-string> */
    private array $classesByGraphqlName = [];

    public function __construct(
        private readonly ScalarTypeTranslator $scalarTypeTranslator,
        private readonly EnumTypeRegistry $enumTypeRegistry,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
    ) {}

    /**
     * Clears the per-build type cache. Must run alongside
     * {@see EnumTypeRegistry::reset()}: a cached input type holding an
     * `EnumType` from a previous build would collide with the freshly
     * minted instance of the same name in the next build ("Schema must
     * contain unique named types").
     */
    public function reset(): void
    {
        $this->typesByClass = [];
        $this->classesByGraphqlName = [];
    }

    /**
     * Returns (and lazily builds) the `InputObjectType` for the given
     * DTO class. Recursive: nested input objects produce / fetch their
     * own `InputObjectType` first.
     *
     * @param class-string<GraphQLInputObject> $inputClass
     */
    public function get(string $inputClass): InputObjectType
    {
        if (isset($this->typesByClass[$inputClass])) {
            return $this->typesByClass[$inputClass];
        }

        $reflection = new ReflectionClass($inputClass);
        if (!$reflection->implementsInterface(GraphQLInputObject::class)) {
            throw new LogicException(sprintf(
                'Class "%s" does not implement %s and cannot be used as a GraphQL input object.',
                $inputClass,
                GraphQLInputObject::class,
            ));
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null || !$constructor->isPublic()) {
            throw new LogicException(sprintf(
                'GraphQLInputObject "%s" must declare a public constructor whose parameters become the input fields.',
                $inputClass,
            ));
        }

        $graphqlName = $reflection->getShortName();
        if (isset($this->classesByGraphqlName[$graphqlName]) && $this->classesByGraphqlName[$graphqlName] !== $inputClass) {
            throw new LogicException(sprintf(
                'GraphQLInputObject name collision: "%s" and "%s" both produce the GraphQL input type name "%s". '
                . 'Rename one of the PHP classes so the unqualified short names diverge.',
                $this->classesByGraphqlName[$graphqlName],
                $inputClass,
                $graphqlName,
            ));
        }
        $this->classesByGraphqlName[$graphqlName] = $inputClass;

        // Resolve descriptions eagerly: they are pure attribute reads and do not recurse into nested DTOs.
        $classDescription = StrictDescriptionAuthoring::resolve(
            $reflection,
            sprintf('Input type "%s" (%s)', $graphqlName, $reflection->getName()),
            'class',
            $this->documentationFindings,
        );

        $fieldDescriptions = [];
        foreach ($constructor->getParameters() as $parameter) {
            $fieldDescriptions[$parameter->name] = StrictDescriptionAuthoring::resolve(
                $parameter,
                sprintf('Input type "%s" field "%s" (%s::$%s)', $graphqlName, $parameter->name, $inputClass, $parameter->name),
                'constructor parameter',
                $this->documentationFindings,
            );
        }

        // Field types stay lazy so self- or mutually-referential DTOs can short-circuit through `typesByClass`.
        $registry = $this;
        $config = [
            'name' => $graphqlName,
            'fields' => static function() use ($registry, $constructor, $fieldDescriptions): array {
                $fields = [];
                foreach ($constructor->getParameters() as $parameter) {
                    $fields[$parameter->name] = $registry->buildField($parameter, $fieldDescriptions[$parameter->name]);
                }

                return $fields;
            },
        ];
        if ($classDescription !== null) {
            $config['description'] = $classDescription;
        }

        $type = new InputObjectType($config);
        $this->typesByClass[$inputClass] = $type;

        return $type;
    }

    /**
     * Resolve the GraphQL input type for a single PHP parameter, using
     * the same parameter metadata that {@see get()} reads. Exposed so
     * {@see MutationFieldFactory} can
     * reuse the exact same scalar / list / input-object mapping for
     * mutation-method parameters and DTO constructor parameters.
     */
    public function typeForParameter(ReflectionParameter $parameter): Type
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            throw new LogicException(sprintf(
                'Parameter %s::%s($%s) must declare a single named type.',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
            ));
        }

        if ($type->getName() === 'array') {
            if ($parameter->getAttributes(GraphQLJson::class) !== []) {
                return $this->wrapNonNull($this->scalarTypeTranslator->byScalarKind(ScalarKind::Json), $type->allowsNull());
            }

            return $this->wrapNonNull($this->arrayParameterType($parameter), $type->allowsNull());
        }

        $typeName = $type->getName();
        if (!$type->isBuiltin() && is_subclass_of($typeName, GraphQLInputObject::class)) {
            /** @var class-string<GraphQLInputObject> $typeName */
            return $this->wrapNonNull($this->get($typeName), $type->allowsNull());
        }

        if (!$type->isBuiltin() && is_subclass_of($typeName, BackedEnum::class)) {
            /** @var class-string<BackedEnum> $typeName */
            return $this->wrapNonNull($this->enumTypeRegistry->for($typeName), $type->allowsNull());
        }

        if ($typeName === 'string' && $parameter->getAttributes(GraphQLId::class) !== []) {
            return $this->wrapNonNull(Type::id(), $type->allowsNull());
        }

        $scalar = $this->scalarTypeTranslator->byPhpType($typeName);
        if ($scalar === null) {
            throw new LogicException(sprintf(
                'Parameter %s::%s($%s) declares unsupported type "%s". '
                . 'Supported types are string, int, float, bool, \\DateTimeInterface, '
                . 'backed enums, GraphQLInputObject implementations, and array (with #[ArrayOf]).',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
                $typeName,
            ));
        }

        return $this->wrapNonNull($scalar, $type->allowsNull());
    }

    /**
     * Hydrate a parsed GraphQL input value into the matching PHP DTO.
     * Recurses into nested input objects and `#[ArrayOf]` lists so the
     * mutation controller method receives a fully-typed object graph.
     *
     * @param class-string<GraphQLInputObject> $inputClass
     * @param mixed $value Parsed value as webonyx hands it in: an
     *                     associative array (or `null` when the input
     *                     itself is nullable).
     */
    public function hydrate(string $inputClass, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value)) {
            throw new LogicException(sprintf(
                'GraphQLInputObject "%s" expected an array payload from the GraphQL parser, got "%s".',
                $inputClass,
                get_debug_type($value),
            ));
        }

        $reflection = new ReflectionClass($inputClass);
        $constructor = $reflection->getConstructor();
        if ($constructor === null || !$constructor->isPublic()) {
            throw new LogicException(sprintf(
                'GraphQLInputObject "%s" must have a public constructor.',
                $inputClass,
            ));
        }

        $args = [];
        foreach ($constructor->getParameters() as $parameter) {
            $args[$parameter->name] = $this->hydrateParameter($parameter, $value[$parameter->name] ?? null, array_key_exists($parameter->name, $value));
        }

        return $reflection->newInstanceArgs($args);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildField(ReflectionParameter $parameter, ?string $description): array
    {
        $field = ['type' => $this->typeForParameter($parameter)];
        if ($parameter->isDefaultValueAvailable()) {
            $defaultValue = $parameter->getDefaultValue();
            // An enum type holds the backing values of its cases, which the hydration turns back into a case
            $field['defaultValue'] = is_array($defaultValue) ? array_map(self::toSchemaValue(...), $defaultValue) : self::toSchemaValue($defaultValue);
        } elseif ($parameter->getType()?->allowsNull()) {
            $field['defaultValue'] = null;
        }
        if ($description !== null) {
            $field['description'] = $description;
        }

        return SensitiveInput::markIfSensitive($parameter, $field);
    }

    /**
     * Hydrates the argument a field declares with {@see buildField()} for a method parameter, from the arguments
     * webonyx hands to the resolver.
     *
     * @param array<string, mixed> $arguments
     */
    public function hydrateArgument(ReflectionParameter $parameter, array $arguments): mixed
    {
        return $this->hydrateParameter(
            $parameter,
            $arguments[$parameter->name] ?? null,
            array_key_exists($parameter->name, $arguments),
        );
    }

    private function hydrateParameter(ReflectionParameter $parameter, mixed $rawValue, bool $present): mixed
    {
        if (!$present) {
            // Required fields without a default surface a TypeError from the DTO constructor.
            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }

            return null;
        }

        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            return $rawValue;
        }

        if ($type->getName() === 'array') {
            $arrayOf = $this->arrayOfAttribute($parameter);
            if ($arrayOf === null || !is_array($rawValue)) {
                return $rawValue;
            }

            $itemClass = $arrayOf->itemClass;
            if (!is_subclass_of($itemClass, GraphQLInputObject::class)) {
                // List items are declared `[Enum!]`, so every parsed item is a non-null backing value.
                if (is_subclass_of($itemClass, BackedEnum::class)) {
                    /** @var class-string<BackedEnum> $itemClass */
                    $enumClass = $itemClass;

                    return array_map(static fn(mixed $item): BackedEnum => $enumClass::from($item), $rawValue);
                }

                // Decode element-wise for `[ID!]` lists.
                if ($itemClass === 'string' && $parameter->getAttributes(GraphQLId::class) !== []) {
                    $contextLabel = $this->contextLabel($parameter);

                    return array_map(
                        static fn(mixed $item, int $i): ?string => MutationFieldFactory::decodeGlobalId(
                            $item,
                            sprintf('%s[%d]', $contextLabel, $i),
                        ),
                        $rawValue,
                        array_keys($rawValue),
                    );
                }

                return $rawValue;
            }

            return array_map(fn(mixed $item): mixed => $this->hydrate($itemClass, $item), $rawValue);
        }

        $typeName = $type->getName();
        if (!$type->isBuiltin() && is_subclass_of($typeName, GraphQLInputObject::class)) {
            return $this->hydrate($typeName, $rawValue);
        }

        // webonyx parses enum input into the backing value (see EnumType::parseValue()); rebuild the PHP enum case.
        if (!$type->isBuiltin() && is_subclass_of($typeName, BackedEnum::class)) {
            /** @var class-string<BackedEnum> $typeName */
            $enumClass = $typeName;

            return $rawValue === null ? null : $enumClass::from($rawValue);
        }

        // Mirror top-level `#[GraphQLId]` decoding so DTO ID fields accept the same opaque tokens.
        if ($typeName === 'string' && $parameter->getAttributes(GraphQLId::class) !== []) {
            return MutationFieldFactory::decodeGlobalId($rawValue, $this->contextLabel($parameter));
        }

        return $rawValue;
    }

    private function contextLabel(ReflectionParameter $parameter): string
    {
        $declaringFunction = $parameter->getDeclaringFunction();
        if (!$declaringFunction instanceof ReflectionMethod || !$declaringFunction->isConstructor()) {
            return sprintf('argument "%s"', $parameter->name);
        }

        return sprintf(
            "DTO field '%s::$%s'",
            $parameter->getDeclaringClass()?->getShortName() ?? 'unknown',
            $parameter->name,
        );
    }

    private function arrayParameterType(ReflectionParameter $parameter): Type
    {
        $arrayOf = $this->arrayOfAttribute($parameter);
        if ($arrayOf === null) {
            throw new LogicException(sprintf(
                'Parameter %s::%s($%s) is typed `array` but is missing the #[ArrayOf(class: ...)] attribute. '
                . 'GraphQL needs the item type to compile the list.',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
            ));
        }

        $itemClass = $arrayOf->itemClass;
        if (is_subclass_of($itemClass, GraphQLInputObject::class)) {
            /** @var class-string<GraphQLInputObject> $itemClass */
            return Type::listOf(Type::nonNull($this->get($itemClass)));
        }

        if (is_subclass_of($itemClass, BackedEnum::class)) {
            /** @var class-string<BackedEnum> $itemClass */
            return Type::listOf(Type::nonNull($this->enumTypeRegistry->for($itemClass)));
        }

        // `#[ArrayOf('string')]` + `#[GraphQLId]` renders as `[ID!]`; element-wise decoding lives in hydrateParameter().
        if ($itemClass === 'string' && $parameter->getAttributes(GraphQLId::class) !== []) {
            return Type::listOf(Type::nonNull(Type::id()));
        }

        $scalar = $this->scalarTypeTranslator->byPhpType($itemClass);
        if ($scalar !== null) {
            return Type::listOf(Type::nonNull($scalar));
        }

        throw new LogicException(sprintf(
            'Parameter %s::%s($%s) #[ArrayOf("%s")] references an unsupported item class. '
            . 'Allowed: GraphQLInputObject implementations, backed enums, or built-in scalars (string, int, float, bool, \\DateTimeInterface).',
            $parameter->getDeclaringClass()->name,
            $parameter->getDeclaringFunction()->name,
            $parameter->name,
            $itemClass,
        ));
    }

    private function arrayOfAttribute(ReflectionParameter $parameter): ?ArrayOf
    {
        $attributes = $parameter->getAttributes(ArrayOf::class);
        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    private function wrapNonNull(Type $inner, bool $allowsNull): Type
    {
        return $allowsNull ? $inner : Type::nonNull($inner);
    }

    private static function toSchemaValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
