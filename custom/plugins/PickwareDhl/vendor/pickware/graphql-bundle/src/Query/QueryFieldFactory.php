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

use LogicException;
use Pickware\GraphqlBundle\AccessScope\AccessScopeCapabilityResolver;
use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\AccessScope\ScopeAuthorizationService;
use Pickware\GraphqlBundle\AccessScope\ScopeGuardedResolver;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\FeatureFlag\GatingFeatureFlag;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLInputObject;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLJson;
use Pickware\GraphqlBundle\Mutation\Input\InputObjectTypeRegistry;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionAttributeKind;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionResolver;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\RootFieldKind;
use Pickware\GraphqlBundle\Schema\RootFieldReflector;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use Shopware\Core\Framework\Context;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Query;

/**
 * Reads the {@see Query} methods of a {@see QueryController} and produces webonyx field definitions for the `Query`
 * root type. A controller that carries {@see ExtendType} for a {@see GraphQLOutputObject} instead contributes its
 * {@see Field} methods as fields of that type, so an argument that only one field uses is an argument of that field.
 *
 *  - Arguments: everything a {@see GraphQLInputObject} field supports (`string`, `int`, `float`, `bool`,
 *    `\DateTimeInterface`, backed enums, `#[GraphQLId]` strings, input objects and `#[ArrayOf]` lists), built and
 *    hydrated by the {@see InputObjectTypeRegistry}. A parameter typed `Context` is injected and not exposed. The
 *    first parameter of a `#[Field]` method receives the object the field belongs to.
 *  - Return types: whatever a {@see GraphQLOutputObject} property supports.
 *  - `#[RequiresGraphQLAccessScopes]` is mandatory on a query. The caller needs the read capability of every listed
 *    scope. A `#[Field]` is reached through a query, so it only declares scopes beyond those of the query.
 *  - `#[Cost]` with a complexity of at least 1 is mandatory, see {@see QueryCost}.
 *  - `#[QueryVersion]` limits the field to an API-version window; without it the field is part of every version. A
 *    field gated by a development feature flag exists only in the floating unstable version and has no window.
 */
final class QueryFieldFactory
{
    private readonly RootFieldReflector $queryReflector;
    private readonly RootFieldReflector $fieldReflector;

    public function __construct(
        private readonly InputObjectTypeRegistry $inputObjectTypeRegistry,
        private readonly OutputObjectTypeRegistry $outputObjectTypeRegistry,
        private readonly ScopeAuthorizationService $scopeAuthorizationService,
        private readonly AccessScopeCapabilityResolver $scopeCapabilityResolver,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
    ) {
        $this->queryReflector = new RootFieldReflector(RootFieldKind::Query);
        $this->fieldReflector = new RootFieldReflector(RootFieldKind::Field);
    }

    /**
     * Returns the root fields of the controller. The `#[Field]` methods of an `#[ExtendType]` controller are added to
     * their output type instead, before the schema materialises it. A `null` version, deployment or gates argument
     * skips the respective filter, as in {@see MutationFieldFactory::fieldsFor()}.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fieldsFor(
        QueryController $controller,
        ?GraphQlApiVersion $version = null,
        ?GraphQlDeployment $deployment = null,
        ?FeatureFlagGates $featureFlagGates = null,
    ): array {
        $class = new ReflectionClass($controller);
        $extendedClass = ($class->getAttributes(ExtendType::class)[0] ?? null)?->newInstance()->getClass();
        if ($extendedClass !== null) {
            $this->extendOutputType($controller, $class, $extendedClass, $version, $deployment, $featureFlagGates);

            return [];
        }

        $fields = [];
        foreach ($this->queryReflector->visibleMethods($class, $version, $deployment, $featureFlagGates) as $visible) {
            $method = $visible['method'];
            $queryAttribute = $method->getAttributes(Query::class)[0]->newInstance();
            $fieldName = $queryAttribute->getName() ?? $method->name;
            if (array_key_exists($fieldName, $fields)) {
                throw new LogicException(sprintf(
                    'Query controller %s declares duplicate query field name "%s".',
                    $controller::class,
                    $fieldName,
                ));
            }
            $coordinate = sprintf('Query "%s" (%s::%s)', $fieldName, $controller::class, $method->name);
            $readCapabilities = $this->scopeCapabilityResolver->readCapabilities(
                $this->queryReflector->requiredAccessScopes($method)->scopes,
                sprintf('Query %s::%s()', $controller::class, $method->name),
            );
            $definition = $this->buildField($controller, $method, $coordinate, $queryAttribute->getDescription(), $visible['featureFlag'], false);
            $definition['resolve'] = ScopeGuardedResolver::allOf($this->scopeAuthorizationService, $readCapabilities, $definition['resolve']);
            $definition['requiresScopes'] = RootFieldReflector::requiresAllOf($readCapabilities);
            $fields[$fieldName] = $definition;
        }

        return $fields;
    }

    /**
     * @param ReflectionClass<QueryController> $class
     * @param class-string $extendedClass
     */
    private function extendOutputType(
        QueryController $controller,
        ReflectionClass $class,
        string $extendedClass,
        ?GraphQlApiVersion $version,
        ?GraphQlDeployment $deployment,
        ?FeatureFlagGates $featureFlagGates,
    ): void {
        if (!is_subclass_of($extendedClass, GraphQLOutputObject::class)) {
            throw new LogicException(sprintf(
                'Query controller %s extends %s, which is no GraphQLOutputObject.',
                $controller::class,
                $extendedClass,
            ));
        }
        if (array_filter($class->getMethods(), static fn(ReflectionMethod $method): bool => $method->getAttributes(Query::class) !== []) !== []) {
            throw new LogicException(sprintf(
                'Query controller %s carries #[ExtendType], so it declares #[Field] methods, not #[Query] methods.',
                $controller::class,
            ));
        }
        foreach ($this->fieldReflector->visibleMethods($class, $version, $deployment, $featureFlagGates) as $visible) {
            $method = $visible['method'];
            $fieldAttribute = $method->getAttributes(Field::class)[0]->newInstance();
            $fieldName = $fieldAttribute->getName() ?? $method->name;
            $coordinate = sprintf('Field "%s" of %s (%s::%s)', $fieldName, $extendedClass, $controller::class, $method->name);
            $sourceType = ($method->getParameters()[0] ?? null)?->getType();
            if (!$sourceType instanceof ReflectionNamedType || $sourceType->getName() !== $extendedClass) {
                throw new LogicException(sprintf('%s: the first parameter has to take the extended %s.', $coordinate, $extendedClass));
            }
            $definition = $this->buildField($controller, $method, $coordinate, $fieldAttribute->getDescription(), $visible['featureFlag'], true);
            if ($method->getAttributes(RequiresGraphQLAccessScopes::class) !== []) {
                $readCapabilities = $this->scopeCapabilityResolver->readCapabilities(
                    $this->fieldReflector->requiredAccessScopes($method)->scopes,
                    $coordinate,
                );
                $definition['resolve'] = ScopeGuardedResolver::allOf($this->scopeAuthorizationService, $readCapabilities, $definition['resolve']);
                $definition['requiresScopes'] = RootFieldReflector::requiresAllOf($readCapabilities);
            }
            $this->outputObjectTypeRegistry->extend($extendedClass, $fieldName, $definition);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildField(
        QueryController $controller,
        ReflectionMethod $method,
        string $coordinate,
        ?string $description,
        ?GatingFeatureFlag $featureFlag,
        bool $takesSource,
    ): array {
        if (DescriptionResolver::read($method)->kind !== DescriptionAttributeKind::Absent) {
            $this->documentationFindings->add(sprintf(
                '%s: #[GraphQLDescription] is not allowed on query methods. Describe it in the #[Query] or #[Field] attribute instead.',
                $coordinate,
            ));
        }
        if ($description === null || trim($description) === '') {
            $this->documentationFindings->add(sprintf('%s: missing description. Provide it in the #[Query] or #[Field] attribute.', $coordinate));
        }
        $reflector = $takesSource ? $this->fieldReflector : $this->queryReflector;

        $args = [];
        $injectors = [];
        $parameters = $method->getParameters();
        if ($takesSource) {
            array_shift($parameters);
        }
        foreach ($parameters as $parameter) {
            if (self::isContextParameter($parameter)) {
                $injectors[] = static fn(Context $context): Context => $context;

                continue;
            }
            $args[$parameter->name] = $this->inputObjectTypeRegistry->buildField(
                $parameter,
                $reflector->argumentDescription($parameter, $coordinate, $this->documentationFindings),
            );
            $inputObjectTypeRegistry = $this->inputObjectTypeRegistry;
            $isJson = $parameter->getAttributes(GraphQLJson::class) !== [];
            $injectors[] = static function(Context $context, array $arguments) use ($inputObjectTypeRegistry, $parameter, $isJson): mixed {
                $value = $inputObjectTypeRegistry->hydrateArgument($parameter, $arguments);
                if ($isJson && $value !== null && !is_array($value)) {
                    throw new GraphQLValidationException(sprintf('Argument "%s" must be a JSON object.', $parameter->name));
                }

                return $value;
            };
        }

        $definition = [
            'type' => $this->outputObjectTypeRegistry->typeOf($method),
            'args' => $args,
            'resolve' => static function(mixed $source, array $arguments, mixed $context) use ($controller, $method, $injectors, $takesSource): mixed {
                $shopwareContext = ContextResolver::shopwareContextFrom($context);
                $callArguments = array_map(static fn(callable $injector): mixed => $injector($shopwareContext, $arguments), $injectors);

                return $method->invoke($controller, ...($takesSource ? [$source, ...$callArguments] : $callArguments));
            },
            'complexity' => QueryCost::fromCost($reflector->requiredCost($method), $method, $coordinate),
        ];
        if ($description !== null && trim($description) !== '') {
            $definition['description'] = $description;
        }
        if ($featureFlag !== null) {
            $definition[FeatureFlagDirective::CONFIG_KEY] = $featureFlag;
        }

        return $definition;
    }

    private static function isContextParameter(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        return $type instanceof ReflectionNamedType && !$type->isBuiltin() && is_a($type->getName(), Context::class, true);
    }
}
