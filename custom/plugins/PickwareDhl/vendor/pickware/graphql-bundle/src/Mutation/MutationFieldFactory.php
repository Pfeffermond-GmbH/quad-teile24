<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation;

use BackedEnum;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use LogicException;
use Pickware\GraphqlBundle\AccessScope\AccessScopeCapabilityResolver;
use Pickware\GraphqlBundle\AccessScope\ScopeAuthorizationService;
use Pickware\GraphqlBundle\AccessScope\ScopeGuardedResolver;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Execution\FieldCallerRequirements;
use Pickware\GraphqlBundle\Execution\GraphQLCallerRequirement;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\FeatureFlag\GatingFeatureFlag;
use Pickware\GraphqlBundle\Mutation\Input\ArrayOf;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLId;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLInputObject;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLJson;
use Pickware\GraphqlBundle\Mutation\Input\InputObjectTypeRegistry;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionAttributeKind;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionResolver;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\EntityClassToTypeRegistry;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\GraphqlBundle\Schema\InvalidGlobalIdException;
use Pickware\GraphqlBundle\Schema\RootFieldKind;
use Pickware\GraphqlBundle\Schema\RootFieldReflector;
use Pickware\GraphqlBundle\Schema\ScalarTypeTranslator;
use Pickware\GraphqlBundle\Schema\SensitiveInput;
use Pickware\GraphqlBundle\StagedUpload\StagedFile;
use Pickware\GraphqlBundle\StagedUpload\StagedFileProvider;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

/**
 * Reads {@see Mutation} and {@see Cost} attributes from a
 * {@see MutationController} and produces webonyx field definitions for the
 * unified `Mutation` root type.
 *
 * Scope of the initial cut:
 *
 *  - Argument types: `string`, `int`, `float`, `bool`, `\DateTimeInterface`,
 *    backed enums (and nullable variants). Parameters typed
 *    `Context $context` or `GraphQLExecutionContext $executionContext`
 *    are auto-injected from the GraphQL execution context; the latter is
 *    for mutations whose result belongs to the calling token.
 *  - Output types: `void` (mapped to `Boolean!` returning `true` on
 *    success), DAL `Entity` subclasses (mapped to the matching ObjectType
 *    via {@see EntityClassToTypeRegistry}), and the same scalar set as
 *    arguments.
 *  - `#[RequiresGraphQLAccessScopes]`: each invocation runs through
 *    {@see ScopeAuthorizationService} before the controller method is
 *    called, so a forbidden mutation surfaces as a `FORBIDDEN` GraphQL
 *    error and the underlying business logic never executes. Shopware's
 *    DAL ACL enforces the underlying privileges through the calling
 *    token's synthesised dedicated role.
 *  - `#[Cost]`: the declared complexity is attached to the field config
 *    so the `QueryComplexity` validation rule charges it against the
 *    request budget exactly once per call.
 *
 * Anything outside this scope (input objects, unions, custom scalar
 * arguments, resolver middlewares) is intentionally deferred so the
 * minimum viable mutation surface lands in one slice.
 */
final class MutationFieldFactory
{
    // Fallback own-cost so unannotated mutations cannot bypass the rate limiter.
    public const MUTATION_DEFAULT_COST = 10;

    public function __construct(
        private readonly EntityClassToTypeRegistry $entityClassToTypeRegistry,
        private readonly ScalarTypeTranslator $scalarTypeTranslator,
        private readonly InputObjectTypeRegistry $inputObjectTypeRegistry,
        private readonly ScopeAuthorizationService $scopeAuthorizationService,
        private readonly AccessScopeCapabilityResolver $scopeCapabilityResolver,
        private readonly MutationResultEntityLoader $mutationResultEntityLoader,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
        // Null where the bundle that stores staged uploads is not installed.
        private readonly ?StagedFileProvider $stagedFileProvider,
    ) {}

    /**
     * @param GraphQlApiVersion|null $version When non-null, mutation methods whose
     *        `#[MutationVersion]` window does not contain the version are skipped.
     *        Passing `null` keeps every `#[Mutation]` method visible — used by
     *        callers that do not care about per-version filtering (e.g. unit
     *        tests, schema-coverage tooling).
     * @param GraphQlDeployment|null $deployment When non-null, the controller or mutation methods hidden in that
     *        deployment are skipped. `null` keeps them, like a `null` version.
     * @param FeatureFlagGates|null $featureFlagGates When non-null together with a version, mutations gated by a
     *        development feature flag the gates do not admit are skipped. `null` keeps them, like a `null` version.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fieldsFor(
        MutationController $controller,
        ?GraphQlApiVersion $version = null,
        ?GraphQlDeployment $deployment = null,
        ?FeatureFlagGates $featureFlagGates = null,
    ): array {
        $fields = [];
        $reflector = new RootFieldReflector(RootFieldKind::Mutation);
        // Cross-controller uniqueness is enforced by the compiler pass; this guards same-class `#[Mutation(name: ...)]` overrides.
        foreach ($reflector->visibleMethods(new ReflectionClass($controller), $version, $deployment, $featureFlagGates) as $visible) {
            $mutationAttribute = $visible['method']->getAttributes(Mutation::class)[0]->newInstance();
            $field = $this->buildField($controller, $visible['method'], $mutationAttribute, $visible['featureFlag'], $reflector);
            if (array_key_exists($field['name'], $fields)) {
                throw new LogicException(sprintf(
                    'Mutation controller %s declares duplicate mutation field name "%s".',
                    $controller::class,
                    $field['name'],
                ));
            }
            $fields[$field['name']] = $field['definition'];
        }

        return $fields;
    }

    /**
     * @return array{name: string, definition: array<string, mixed>}
     */
    private function buildField(
        MutationController $controller,
        ReflectionMethod $method,
        Mutation $mutationAttribute,
        ?GatingFeatureFlag $featureFlag,
        RootFieldReflector $reflector,
    ): array {
        $fieldName = $mutationAttribute->getName() ?? $method->name;
        $description = $mutationAttribute->getDescription();
        $cost = $this->firstAttribute($method, Cost::class);

        // Mutation methods are documented via `#[Mutation(description: …)]`; an additional `#[GraphQLDescription]` here is a duplicate source.
        $methodDescription = DescriptionResolver::read($method);
        if ($methodDescription->kind !== DescriptionAttributeKind::Absent) {
            $this->documentationFindings->add(sprintf(
                'Mutation "%s" (%s::%s): #[GraphQLDescription] is not allowed on mutation methods. Use #[Mutation(description: \'…\')] instead.',
                $fieldName,
                $controller::class,
                $method->name,
            ));
        }
        if ($description === null) {
            $this->documentationFindings->add(sprintf(
                'Mutation "%s" (%s::%s): missing description. Provide #[Mutation(name: \'%s\', description: \'…\')] (or pass `description: null` to explicitly opt out, once GraphQLite supports it).',
                $fieldName,
                $controller::class,
                $method->name,
                $fieldName,
            ));
        } elseif (trim($description) === '') {
            $this->documentationFindings->add(sprintf(
                'Mutation "%s" (%s::%s): description is empty / whitespace. Either write a real description or pass `description: null` to explicitly opt out.',
                $fieldName,
                $controller::class,
                $method->name,
            ));
        }

        $args = [];
        $injectors = [];
        $argDescriptions = [];
        $callerRequirements = [];
        foreach ($method->getParameters() as $parameter) {
            $parameterType = $parameter->getType();
            if ($parameterType instanceof ReflectionNamedType && !$parameterType->isBuiltin() && is_a($parameterType->getName(), StagedFile::class, true)) {
                $callerRequirements[] = GraphQLCallerRequirement::StagedUpload;
            }
            $resolution = $this->resolveParameter($parameter);
            if ($resolution['kind'] === 'context') {
                $injectors[$parameter->name] = static fn(Context $context): Context => $context;

                continue;
            }
            if ($resolution['kind'] === 'execution_context') {
                $callerRequirements[] = GraphQLCallerRequirement::ApiTokenIdentity;
                $injectors[$parameter->name] = static function(Context $context, array $arguments, mixed $contextValue): GraphQLExecutionContext {
                    if (!$contextValue instanceof GraphQLExecutionContext) {
                        throw new LogicException(sprintf(
                            'A mutation parameter typed %s can only be injected on the authenticated HTTP endpoint; the resolver received "%s" as its context value.',
                            GraphQLExecutionContext::class,
                            get_debug_type($contextValue),
                        ));
                    }

                    return $contextValue;
                };

                continue;
            }
            $args[$parameter->name] = SensitiveInput::markIfSensitive($parameter, $resolution['arg']);
            $injectors[$parameter->name] = $resolution['extract'];
            $argDescriptions[$parameter->name] = $reflector->argumentDescription(
                $parameter,
                sprintf('Mutation "%s" (%s::%s)', $fieldName, $controller::class, $method->name),
                $this->documentationFindings,
            );
        }
        foreach ($argDescriptions as $argName => $argDescription) {
            if ($argDescription !== null) {
                $args[$argName]['description'] = $argDescription;
            }
        }

        $outputType = $this->resolveOutputType($method, $featureFlag);

        $controllerInstance = $controller;
        $resultLoader = $this->mutationResultEntityLoader;

        $resolveFn = static function(
            mixed $rootValue,
            array $arguments,
            mixed $context,
            ?ResolveInfo $info = null,
        ) use (
            $controllerInstance,
            $method,
            $injectors,
            $resultLoader,
        ): mixed {
            $shopwareContext = ContextResolver::shopwareContextFrom($context);

            $callArgs = [];
            foreach ($injectors as $parameterName => $injector) {
                $callArgs[] = $injector($shopwareContext, $arguments, $context);
            }

            $result = $method->invoke($controllerInstance, ...$callArgs);

            if ($method->getReturnType() instanceof ReflectionNamedType && $method->getReturnType()->getName() === 'void') {
                return true;
            }

            // Reload via ResolveInfoToCriteria so client-selected associations on the returned entity resolve.
            if ($info !== null && $result instanceof Entity) {
                return $resultLoader->reload($result, $info, $shopwareContext);
            }

            return $result;
        };

        $writeCapabilities = $this->scopeCapabilityResolver->writeCapabilities(
            $reflector->requiredAccessScopes($method)->scopes,
            sprintf('Mutation %s::%s()', $controller::class, $method->name),
        );
        $resolveFn = ScopeGuardedResolver::allOf(
            $this->scopeAuthorizationService,
            $writeCapabilities,
            $resolveFn,
        );

        $definition = [
            'type' => $outputType,
            'args' => $args,
            'resolve' => $resolveFn,
        ];

        if ($description !== null && trim($description) !== '') {
            $definition['description'] = $description;
        }
        if ($featureFlag !== null) {
            $definition[FeatureFlagDirective::CONFIG_KEY] = $featureFlag;
        }
        if ($writeCapabilities !== []) {
            // Side-channel consumed by PickwareSchemaPrinter to emit the SDL `@requiresScopes` directive.
            $definition['requiresScopes'] = RootFieldReflector::requiresAllOf($writeCapabilities);
        }
        if ($callerRequirements !== []) {
            $definition[FieldCallerRequirements::CONFIG_KEY] = array_values(array_unique($callerRequirements, SORT_REGULAR));
        }
        // Ensure even bare `mutation { foo }` is billed the fallback own-cost.
        $ownCost = ($cost !== null && $cost->complexity > 0) ? $cost->complexity : self::MUTATION_DEFAULT_COST;
        $definition['complexity'] = static fn(int $childrenComplexity): int => $childrenComplexity + $ownCost;

        return [
            'name' => $fieldName,
            'definition' => $definition,
        ];
    }

    /**
     * @template T of object
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    private function firstAttribute(ReflectionMethod $method, string $attributeClass): ?object
    {
        $attributes = $method->getAttributes($attributeClass);
        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    /**
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>, mixed): mixed}|array{kind: 'context'}|array{kind: 'execution_context'}
     */
    private function resolveParameter(ReflectionParameter $parameter): array
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            throw new LogicException(sprintf(
                'Mutation parameter %s::%s($%s) must declare a single named type. Union and intersection parameter types are not supported.',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
            ));
        }

        if (!$type->isBuiltin() && is_a($type->getName(), Context::class, true)) {
            return ['kind' => 'context'];
        }
        if (!$type->isBuiltin() && is_a($type->getName(), GraphQLExecutionContext::class, true)) {
            return ['kind' => 'execution_context'];
        }
        if (!$type->isBuiltin() && is_a($type->getName(), StagedFile::class, true)) {
            return $this->resolveStagedFileArg($parameter, $type);
        }

        // Input objects (single or list-of) go through the dedicated
        // registry so the same DTO class produces the same InputObjectType
        // across every mutation that references it.
        $inputObjectArg = $this->resolveInputObjectArg($parameter, $type);
        if ($inputObjectArg !== null) {
            return $inputObjectArg;
        }

        $globalIdArg = $this->resolveGlobalIdArg($parameter, $type);
        if ($globalIdArg !== null) {
            return $globalIdArg;
        }

        $enumArg = $this->resolveEnumArg($parameter, $type);
        if ($enumArg !== null) {
            return $enumArg;
        }

        $jsonArg = $this->resolveJsonArg($parameter, $type);
        if ($jsonArg !== null) {
            return $jsonArg;
        }

        $allowsNull = $type->allowsNull();
        $graphqlType = $this->scalarTypeTranslator->byPhpType($type->getName());
        if ($graphqlType === null) {
            throw new LogicException(sprintf(
                'Mutation parameter %s::%s($%s) declares unsupported type "%s". '
                . 'Supported argument types are string, int, float, bool, \\DateTimeInterface, backed enums, '
                . 'GraphQLInputObject implementations, array of GraphQLInputObject (with #[ArrayOf]), StagedFile, Context, and GraphQLExecutionContext.',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
                $type->getName(),
            ));
        }

        $argType = $allowsNull ? $graphqlType : Type::nonNull($graphqlType);
        $arg = ['type' => $argType];
        if ($parameter->isDefaultValueAvailable()) {
            $arg['defaultValue'] = $parameter->getDefaultValue();
        }

        $name = $parameter->name;

        return [
            'kind' => 'arg',
            'arg' => $arg,
            'extract' => static fn(Context $context, array $arguments): mixed => $arguments[$name] ?? null,
        ];
    }

    /**
     * Returns an arg resolution when the parameter is an `array`
     * annotated with {@see GraphQLJson}. The GraphQL type is the shared
     * `JSON` scalar; the decoded value is handed straight to the
     * controller. A JSON literal that is not an object or array (a bare
     * scalar) is rejected with `BAD_REQUEST` so the `array` parameter is
     * never handed a non-array value.
     *
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>): mixed}|null
     */
    private function resolveJsonArg(ReflectionParameter $parameter, ReflectionNamedType $type): ?array
    {
        if ($type->getName() !== 'array' || $parameter->getAttributes(GraphQLJson::class) === []) {
            return null;
        }

        $arg = ['type' => $this->inputObjectTypeRegistry->typeForParameter($parameter)];
        if ($parameter->isDefaultValueAvailable()) {
            $arg['defaultValue'] = $parameter->getDefaultValue();
        }
        $name = $parameter->name;

        return [
            'kind' => 'arg',
            'arg' => $arg,
            'extract' => static function(Context $context, array $arguments) use ($name): ?array {
                $raw = $arguments[$name] ?? null;
                if ($raw !== null && !is_array($raw)) {
                    throw new GraphQLValidationException(sprintf('Argument "%s" must be a JSON object.', $name));
                }

                return $raw;
            },
        ];
    }

    /**
     * Returns an arg resolution when the parameter declares a backed
     * enum. The GraphQL type is the shared `EnumType` minted by the
     * {@see EnumTypeRegistry} (via the
     * input registry, so read and write schema reuse the same
     * instance). webonyx parses enum input into the backing value; the
     * extractor rebuilds the PHP enum case so the controller method
     * receives a real enum instance.
     *
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>): mixed}|null
     */
    private function resolveEnumArg(ReflectionParameter $parameter, ReflectionNamedType $type): ?array
    {
        $typeName = $type->getName();
        if ($type->isBuiltin() || !is_subclass_of($typeName, BackedEnum::class)) {
            return null;
        }
        /** @var class-string<BackedEnum> $typeName */
        $enumClass = $typeName;

        $arg = ['type' => $this->inputObjectTypeRegistry->typeForParameter($parameter)];
        if ($parameter->isDefaultValueAvailable()) {
            // The enum type holds the backing values of its cases, which `extract` turns back into a case
            $arg['defaultValue'] = $parameter->getDefaultValue()?->value;
        }
        $name = $parameter->name;

        return [
            'kind' => 'arg',
            'arg' => $arg,
            'extract' => static function(Context $context, array $arguments) use ($name, $enumClass): ?BackedEnum {
                $raw = $arguments[$name] ?? null;

                return $raw === null ? null : $enumClass::from($raw);
            },
        ];
    }

    /**
     * Returns an arg resolution when the parameter declares a
     * {@see GraphQLInputObject} (single) or `array` annotated with
     * {@see ArrayOf} pointing at a `GraphQLInputObject`. Hydration
     * happens at resolve-time so the controller method receives a
     * fully-typed DTO graph instead of the raw associative array
     * webonyx hands in.
     *
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>): mixed}|null
     */
    private function resolveInputObjectArg(ReflectionParameter $parameter, ReflectionNamedType $type): ?array
    {
        $typeName = $type->getName();

        if (!$type->isBuiltin() && is_subclass_of($typeName, GraphQLInputObject::class)) {
            /** @var class-string<GraphQLInputObject> $typeName */
            $inputType = $this->inputObjectTypeRegistry->get($typeName);
            $argType = $type->allowsNull() ? $inputType : Type::nonNull($inputType);
            $arg = ['type' => $argType];
            if ($parameter->isDefaultValueAvailable()) {
                $arg['defaultValue'] = $parameter->getDefaultValue();
            }
            $name = $parameter->name;
            $registry = $this->inputObjectTypeRegistry;

            return [
                'kind' => 'arg',
                'arg' => $arg,
                'extract' => static fn(Context $context, array $arguments): mixed => $registry->hydrate($typeName, $arguments[$name] ?? null),
            ];
        }

        if ($typeName !== 'array') {
            return null;
        }

        $arrayOf = $this->arrayOfAttribute($parameter);
        if ($arrayOf === null) {
            return null;
        }

        $itemClass = $arrayOf->itemClass;
        if (!is_subclass_of($itemClass, GraphQLInputObject::class)) {
            // Delegate scalar/enum `#[ArrayOf]` to typeForParameter() so validation stays aligned with DTO fields.
            $argType = $this->inputObjectTypeRegistry->typeForParameter($parameter);
            $arg = ['type' => $argType];
            if ($parameter->isDefaultValueAvailable()) {
                $arg['defaultValue'] = $parameter->getDefaultValue();
            }
            $name = $parameter->name;

            if (is_subclass_of($itemClass, BackedEnum::class)) {
                /** @var class-string<BackedEnum> $itemClass */
                $enumClass = $itemClass;

                return [
                    'kind' => 'arg',
                    'arg' => $arg,
                    'extract' => static function(Context $context, array $arguments) use ($name, $enumClass): ?array {
                        $raw = $arguments[$name] ?? null;
                        if ($raw === null) {
                            return null;
                        }

                        // List items are declared `[Enum!]`, so every parsed item is a non-null backing value.
                        return array_map(static fn(mixed $item): BackedEnum => $enumClass::from($item), (array) $raw);
                    },
                ];
            }

            if ($itemClass === 'string' && $parameter->getAttributes(GraphQLId::class) !== []) {
                return [
                    'kind' => 'arg',
                    'arg' => $arg,
                    'extract' => static function(Context $context, array $arguments) use ($name): ?array {
                        $raw = $arguments[$name] ?? null;
                        if ($raw === null) {
                            return null;
                        }

                        return array_map(
                            static fn(mixed $item, int $index): mixed => self::decodeGlobalId(
                                $item,
                                sprintf('argument "%s"[%d]', $name, $index),
                            ),
                            (array) $raw,
                            array_keys((array) $raw),
                        );
                    },
                ];
            }

            return [
                'kind' => 'arg',
                'arg' => $arg,
                'extract' => static fn(Context $context, array $arguments): mixed => $arguments[$name] ?? null,
            ];
        }

        /** @var class-string<GraphQLInputObject> $itemClass */
        $itemType = $this->inputObjectTypeRegistry->get($itemClass);
        $listType = Type::listOf(Type::nonNull($itemType));
        $argType = $type->allowsNull() ? $listType : Type::nonNull($listType);
        $arg = ['type' => $argType];
        if ($parameter->isDefaultValueAvailable()) {
            $arg['defaultValue'] = $parameter->getDefaultValue();
        }
        $name = $parameter->name;
        $registry = $this->inputObjectTypeRegistry;

        return [
            'kind' => 'arg',
            'arg' => $arg,
            'extract' => static function(Context $context, array $arguments) use ($name, $registry, $itemClass): ?array {
                $raw = $arguments[$name] ?? null;
                if ($raw === null) {
                    return null;
                }

                return array_map(static fn(mixed $item): mixed => $registry->hydrate($itemClass, $item), (array) $raw);
            },
        ];
    }

    private function arrayOfAttribute(ReflectionParameter $parameter): ?ArrayOf
    {
        $attributes = $parameter->getAttributes(ArrayOf::class);
        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    /**
     * Produce an `ID`-typed mutation argument that is decoded via
     * {@see GlobalId::decode()} before the controller method sees the
     * value. Only triggers when the parameter carries {@see GraphQLId}
     * *and* declares a `string` type — any other PHP type with the
     * attribute is a programmer error and surfaces as a
     * {@see LogicException} at compile time. Malformed payloads surface
     * as a wire-level `BAD_REQUEST` envelope; there is no silent
     * raw-DAL-ID fallback at the top-level argument boundary.
     *
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>): mixed}|null
     */
    private function resolveGlobalIdArg(ReflectionParameter $parameter, ReflectionNamedType $type): ?array
    {
        $attributes = $parameter->getAttributes(GraphQLId::class);
        if ($attributes === []) {
            return null;
        }

        if ($type->getName() !== 'string') {
            throw new LogicException(sprintf(
                'Mutation parameter %s::%s($%s) declares #[GraphQLId] but its PHP type "%s" is not "string".',
                $parameter->getDeclaringClass()->name,
                $parameter->getDeclaringFunction()->name,
                $parameter->name,
                $type->getName(),
            ));
        }

        $allowsNull = $type->allowsNull();
        $argType = $allowsNull ? Type::id() : Type::nonNull(Type::id());
        $arg = ['type' => $argType];
        if ($parameter->isDefaultValueAvailable()) {
            $arg['defaultValue'] = $parameter->getDefaultValue();
        }
        $name = $parameter->name;

        return [
            'kind' => 'arg',
            'arg' => $arg,
            'extract' => static function(Context $context, array $arguments) use ($name, $allowsNull): ?string {
                $raw = $arguments[$name] ?? null;
                if ($raw === null) {
                    if ($allowsNull) {
                        return null;
                    }

                    throw new GraphQLValidationException(sprintf(
                        'Required global ID argument "%s" is missing.',
                        $name,
                    ));
                }

                if (!is_string($raw)) {
                    throw new GraphQLValidationException(sprintf(
                        'Global ID argument "%s" must be a string, got %s.',
                        $name,
                        get_debug_type($raw),
                    ));
                }

                try {
                    $decoded = GlobalId::decode($raw);
                } catch (InvalidGlobalIdException $exception) {
                    throw new GraphQLValidationException(
                        sprintf('Global ID argument "%s" is malformed: %s', $name, $exception->getMessage()),
                        previous: $exception,
                    );
                }

                return $decoded['id'];
            },
        ];
    }

    /**
     * The client passes the `ID` of a staged upload; the controller method receives the uploaded file.
     *
     * @return array{kind: 'arg', arg: array<string, mixed>, extract: callable(Context, array<string, mixed>, mixed): ?StagedFile}
     */
    private function resolveStagedFileArg(ReflectionParameter $parameter, ReflectionNamedType $type): array
    {
        $name = $parameter->name;
        $stagedFileProvider = $this->stagedFileProvider;

        return [
            'kind' => 'arg',
            'arg' => ['type' => $type->allowsNull() ? Type::id() : Type::nonNull(Type::id())],
            'extract' => static function(Context $context, array $arguments, mixed $contextValue) use ($name, $stagedFileProvider): ?StagedFile {
                $stagedUploadId = self::decodeGlobalId($arguments[$name] ?? null, sprintf('argument "%s"', $name));
                if ($stagedUploadId === null) {
                    return null;
                }
                if ($stagedFileProvider === null) {
                    throw new LogicException(sprintf(
                        'Mutation argument "%s" takes a staged upload, but no %s is registered.',
                        $name,
                        StagedFileProvider::class,
                    ));
                }
                if (!$contextValue instanceof GraphQLExecutionContext) {
                    throw new LogicException(sprintf(
                        'Staged uploads can only be read on the authenticated HTTP endpoint; the resolver received "%s" as its context value.',
                        get_debug_type($contextValue),
                    ));
                }

                return $stagedFileProvider->getStagedFile($stagedUploadId, $contextValue);
            },
        ];
    }

    private function resolveOutputType(ReflectionMethod $method, ?GatingFeatureFlag $featureFlag): Type
    {
        $type = $method->getReturnType();
        if (!$type instanceof ReflectionNamedType) {
            throw new LogicException(sprintf(
                'Mutation %s::%s() must declare a single named return type. Union and intersection return types are not supported.',
                $method->class,
                $method->name,
            ));
        }

        $name = $type->getName();
        if ($name === 'void') {
            return Type::nonNull(Type::boolean());
        }

        $scalar = $this->scalarTypeTranslator->byPhpType($name);
        if ($scalar !== null) {
            return $type->allowsNull() ? $scalar : Type::nonNull($scalar);
        }

        if (!$type->isBuiltin()) {
            if (!is_a($name, Entity::class, true)) {
                throw new LogicException(sprintf(
                    'Mutation %s::%s() returns "%s" which is not a DAL Entity subclass or supported scalar.',
                    $method->class,
                    $method->name,
                    $name,
                ));
            }

            /** @var class-string<Entity> $name */
            $objectType = $this->entityClassToTypeRegistry->find($name);
            if ($objectType === null) {
                throw new LogicException(sprintf(
                    'Mutation %s::%s() returns DAL Entity "%s" but no EntityExposure registers a GraphQL ObjectType for it.',
                    $method->class,
                    $method->name,
                    $name,
                ));
            }
            // Checked whenever the type is present, so the SDL dump catches what breaks the schema once the flag is off.
            $objectTypeFeatureFlag = FeatureFlagDirective::findFeatureFlagInTypeConfig($objectType->config);
            if ($objectTypeFeatureFlag !== null && ($featureFlag === null || !$objectTypeFeatureFlag->equals($featureFlag))) {
                throw new LogicException(sprintf(
                    'Mutation %s::%s() returns the type "%s", which is gated by the development feature flag "%s". '
                    . 'Gate the mutation by the same flag.',
                    $method->class,
                    $method->name,
                    $objectType->name,
                    $objectTypeFeatureFlag->name,
                ));
            }

            return $type->allowsNull() ? $objectType : Type::nonNull($objectType);
        }

        $scalar = $this->scalarTypeTranslator->byPhpType($name);
        if ($scalar === null) {
            throw new LogicException(sprintf(
                'Mutation %s::%s() declares unsupported return type "%s".',
                $method->class,
                $method->name,
                $name,
            ));
        }

        return $type->allowsNull() ? $scalar : Type::nonNull($scalar);
    }

    /**
     * Decode a Relay global id to its inner DAL id. Validates strictly:
     * malformed payloads surface as a wire-level `BAD_REQUEST` envelope
     * regardless of whether the id arrives via a top-level mutation
     * argument or an input-object DTO field. There is no raw-DAL-ID
     * fallback at either boundary.
     *
     * Top-level mutation arguments call {@see resolveGlobalIdArg()},
     * which performs the same validation with richer error messages;
     * DTOs call this helper from {@see InputObjectTypeRegistry}.
     *
     * @param string $contextForError Caller-supplied label used in the
     *                                error message (e.g. "DTO field
     *                                'MyInput::$id'"). Helps users
     *                                pinpoint which field is malformed.
     *
     * @internal Shared with {@see InputObjectTypeRegistry}.
     */
    public static function decodeGlobalId(mixed $value, string $contextForError): mixed
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new GraphQLValidationException(sprintf(
                'Global ID %s must be a string, got %s.',
                $contextForError,
                get_debug_type($value),
            ));
        }
        try {
            return GlobalId::decode($value)['id'];
        } catch (InvalidGlobalIdException $exception) {
            throw new GraphQLValidationException(
                sprintf('Global ID %s is malformed: %s', $contextForError, $exception->getMessage()),
                previous: $exception,
            );
        }
    }
}
