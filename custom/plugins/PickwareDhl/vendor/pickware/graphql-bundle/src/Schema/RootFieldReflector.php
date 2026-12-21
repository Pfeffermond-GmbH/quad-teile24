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

use LogicException;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessCapability;
use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\FeatureFlag\GatedByDevelopmentFeatureFlag;
use Pickware\GraphqlBundle\FeatureFlag\GatingFeatureFlag;
use Pickware\GraphqlBundle\Mutation\Input\ArrayOf;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLInputObject;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Pickware\GraphqlBundle\Query\QueryFieldFactory;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionAttributeKind;
use Pickware\GraphqlBundle\Schema\Documentation\DescriptionResolver;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\Documentation\StrictDescriptionAuthoring;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\GraphqlBundle\Version\GraphQlApiVersionWindow;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use TheCodingMachine\GraphQLite\Annotations\Cost;

/**
 * What the {@see QueryFieldFactory} and the {@see MutationFieldFactory} read the same way from the methods of a
 * controller: which methods the deployment, the feature flags and the API version admit, the mandatory
 * `#[RequiresGraphQLAccessScopes]` and `#[Cost]`, and the descriptions of the arguments.
 */
#[Exclude]
final readonly class RootFieldReflector
{
    public function __construct(
        private RootFieldKind $kind,
    ) {}

    /**
     * The public methods of the controller that carry the attribute and are part of the schema. A `null` version,
     * deployment or gates argument skips the respective filter.
     *
     * @param ReflectionClass<covariant object> $class
     * @return list<array{method: ReflectionMethod, featureFlag: ?GatingFeatureFlag}>
     */
    public function visibleMethods(
        ReflectionClass $class,
        ?GraphQlApiVersion $version,
        ?GraphQlDeployment $deployment,
        ?FeatureFlagGates $featureFlagGates,
    ): array {
        if ($deployment !== null && $deployment->hides($class)) {
            return [];
        }
        $controllerFeatureFlag = GatedByDevelopmentFeatureFlag::findFeatureFlagOn($class);

        $methods = [];
        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getAttributes($this->kind->attributeClass()) === []) {
                continue;
            }
            $featureFlag = $this->gatingFeatureFlag($method, $controllerFeatureFlag);
            if ($deployment !== null && $deployment->hides($method)) {
                continue;
            }
            if ($version !== null && $featureFlagGates !== null && !$featureFlagGates->admits($featureFlag, $version)) {
                continue;
            }
            if ($version !== null && !$this->isVisibleForVersion($method, $version)) {
                continue;
            }
            $methods[] = [
                'method' => $method,
                'featureFlag' => $featureFlag,
            ];
        }

        return $methods;
    }

    public function requiredAccessScopes(ReflectionMethod $method): RequiresGraphQLAccessScopes
    {
        $attribute = $method->getAttributes(RequiresGraphQLAccessScopes::class)[0] ?? null;
        if ($attribute === null) {
            throw new LogicException(sprintf(
                '%s %s::%s() is missing the required #[RequiresGraphQLAccessScopes] attribute. Every #[%s] method must '
                . 'declare at least one GraphQLAccessScope so the framework can enforce authorization.',
                $this->kind->value,
                $method->class,
                $method->name,
                $this->kind->value,
            ));
        }

        return $attribute->newInstance();
    }

    /**
     * Without a cost, a field would be billed whatever a fallback says, so nobody would think about what it costs.
     */
    public function requiredCost(ReflectionMethod $method): Cost
    {
        $cost = ($method->getAttributes(Cost::class)[0] ?? null)?->newInstance();
        if ($cost === null || $cost->complexity < 1) {
            throw new LogicException(sprintf(
                '%s %s::%s() needs #[Cost] with a complexity of at least 1, which the rate limiter charges for every call.',
                $this->kind->value,
                $method->class,
                $method->name,
            ));
        }

        return $cost;
    }

    /**
     * The side channel that the schema printer turns into the SDL `@requiresScopes` directive.
     *
     * @param list<GraphQLAccessCapability> $capabilities
     * @return array{anyOf: list<string>, allOf: list<string>}
     */
    public static function requiresAllOf(array $capabilities): array
    {
        return [
            'anyOf' => [],
            'allOf' => array_map(static fn(GraphQLAccessCapability $capability): string => $capability->toString(), $capabilities),
        ];
    }

    /**
     * An input-object argument is documented by its input type, every other argument by its own
     * `#[GraphQLDescription]`.
     */
    public function argumentDescription(
        ReflectionParameter $parameter,
        string $fieldCoordinate,
        SchemaDocumentationFindingsAggregator $documentationFindings,
    ): ?string {
        $coordinate = sprintf('%s argument "%s"', $fieldCoordinate, $parameter->name);
        if (self::isInputObjectParameter($parameter)) {
            if (DescriptionResolver::read($parameter)->kind !== DescriptionAttributeKind::Absent) {
                $documentationFindings->add(sprintf(
                    '%s: #[GraphQLDescription] is not allowed on input-object arguments — the input type documents '
                    . 'itself. Remove the attribute and (if needed) describe the type via #[GraphQLDescription] on '
                    . 'the input class.',
                    $coordinate,
                ));
            }

            return null;
        }

        return StrictDescriptionAuthoring::resolve($parameter, $coordinate, 'parameter', $documentationFindings);
    }

    private static function isInputObjectParameter(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            return false;
        }
        $itemClass = $type->getName();
        if ($itemClass === 'array') {
            $itemClass = ($parameter->getAttributes(ArrayOf::class)[0] ?? null)?->newInstance()->itemClass;
        }

        return $itemClass !== null && is_subclass_of($itemClass, GraphQLInputObject::class);
    }

    private function gatingFeatureFlag(ReflectionMethod $method, ?GatingFeatureFlag $controllerFeatureFlag): ?GatingFeatureFlag
    {
        $methodFeatureFlag = GatedByDevelopmentFeatureFlag::findFeatureFlagOn($method);
        if ($methodFeatureFlag !== null && $controllerFeatureFlag !== null && !$methodFeatureFlag->equals($controllerFeatureFlag)) {
            throw new LogicException(sprintf(
                '%s %s::%s() is gated by the development feature flag "%s", but its controller already is by "%s". '
                . 'Gate a %s by one flag only.',
                $this->kind->value,
                $method->class,
                $method->name,
                $methodFeatureFlag->name,
                $controllerFeatureFlag->name,
                mb_strtolower($this->kind->value),
            ));
        }
        $featureFlag = $methodFeatureFlag ?? $controllerFeatureFlag;
        if ($featureFlag !== null && $method->getAttributes($this->kind->versionAttributeClass()) !== []) {
            throw new LogicException(sprintf(
                '%s %s::%s() is gated by the development feature flag "%s", which already limits it to the '
                . 'floating unstable API version. Remove its #[%s], or the flag.',
                $this->kind->value,
                $method->class,
                $method->name,
                $featureFlag->name,
                (new ReflectionClass($this->kind->versionAttributeClass()))->getShortName(),
            ));
        }

        return $featureFlag;
    }

    private function isVisibleForVersion(ReflectionMethod $method, GraphQlApiVersion $version): bool
    {
        $window = ($method->getAttributes($this->kind->versionAttributeClass())[0] ?? null)?->newInstance();

        return $window === null || GraphQlApiVersionWindow::contains($version, $window->sinceVersion, $window->removedInVersion);
    }
}
