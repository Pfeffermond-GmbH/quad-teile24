<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\DependencyInjection;

use LogicException;
use Pickware\GraphqlBundle\Cache\SchemaBlueprintCompiler;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Pickware\GraphqlBundle\Mutation\MutationController;
use Pickware\GraphqlBundle\Mutation\MutationControllerLocator;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

/**
 * Discovers tagged {@see EntityExposure} / {@see EntityExposureExtension}
 * services, validates the structural invariants, and registers a
 * fully-populated {@see EntityExposureRegistry} for the schema builder to
 * consume.
 *
 * The DAL-aware checks (`hiddenFields` / `fieldOverrides` reference real
 * fields) are intentionally deferred to runtime when the registry is
 * consumed: at compile time the EntityDefinition metadata is not available
 * without booting the kernel, and we do not want to push DAL bootstrapping
 * into the container compilation phase. The compiler pass runs all
 * structural checks that are possible from service definitions alone.
 */
final class EntityExposureCompilerPass implements CompilerPassInterface
{
    /**
     * Container parameter mapping every extension dropped for lack of an owning exposure to its target definition.
     */
    public const EXTENSION_TARGETS_WITHOUT_EXPOSURE_PARAMETER = 'pickware_graphql.extension_targets_without_exposure';

    public function process(ContainerBuilder $container): void
    {
        $exposureIds = array_keys($container->findTaggedServiceIds(PickwareGraphqlBundle::ENTITY_EXPOSURE_TAG));
        $extensionIds = array_keys($container->findTaggedServiceIds(PickwareGraphqlBundle::ENTITY_EXPOSURE_EXTENSION_TAG));
        $inlinedAssociationExtensionIds = array_keys($container->findTaggedServiceIds(PickwareGraphqlBundle::INLINED_ASSOCIATION_EXTENSION_TAG));
        $mutationControllerIds = array_keys($container->findTaggedServiceIds(PickwareGraphqlBundle::MUTATION_CONTROLLER_TAG));

        $exposureClasses = $this->resolveTaggedClasses($container, $exposureIds, EntityExposure::class);
        $extensionClasses = $this->resolveTaggedClasses($container, $extensionIds, EntityExposureExtension::class);
        $inlinedAssociationExtensionClasses = $this->resolveTaggedClasses(
            $container,
            $inlinedAssociationExtensionIds,
            InlinedAssociationExposureExtension::class,
        );

        $exposuresByDefinition = $this->collectExposures($exposureClasses);
        $extensionsByTargetDefinition = $this->collectExtensions($extensionClasses);
        $inlinedAssociationExtensionsByTargetDefinition = $this->collectInlinedAssociationExtensions(
            $inlinedAssociationExtensionClasses,
        );
        // The owning exposure may live in another plugin that is missing or too old to expose the entity yet.
        $extensionsByDefinition = array_intersect_key($extensionsByTargetDefinition, $exposuresByDefinition);
        $inlinedAssociationExtensionsByDefinition = array_intersect_key(
            $inlinedAssociationExtensionsByTargetDefinition,
            $exposuresByDefinition,
        );
        $container->setParameter(self::EXTENSION_TARGETS_WITHOUT_EXPOSURE_PARAMETER, [
            ...$this->targetDefinitionsByExtensionClass(
                array_diff_key($extensionsByTargetDefinition, $exposuresByDefinition),
            ),
            ...$this->targetDefinitionsByExtensionClass(
                array_diff_key($inlinedAssociationExtensionsByTargetDefinition, $exposuresByDefinition),
            ),
        ]);

        $referencedMutationIds = [];
        foreach ($exposuresByDefinition as $definition => $exposureSpec) {
            $this->validateExposureFieldOverrides($exposureSpec['class'], $exposureSpec['instance']);
            $this->validateAllowListFieldsConsistency($exposureSpec['class'], $exposureSpec['instance']);
            $this->validateNoNameCollisions(
                $definition,
                $exposureSpec,
                $extensionsByDefinition[$definition] ?? [],
                $inlinedAssociationExtensionsByDefinition[$definition] ?? [],
            );

            foreach ($exposureSpec['instance']->customMutations() as $mutationServiceId) {
                $this->assertMutationServiceIsTagged(
                    $mutationServiceId,
                    $mutationControllerIds,
                    $exposureSpec['class'],
                );
                $referencedMutationIds[$mutationServiceId] = true;
            }
        }

        // Extensions can also contribute mutation controllers, which lets a
        // downstream bundle attach a mutation onto a type whose owner
        // exposure lives elsewhere. Validate and collect those too so the
        // schema builder sees one merged set.
        foreach ($extensionsByDefinition as $extensions) {
            foreach ($extensions as $extensionSpec) {
                foreach ($extensionSpec['instance']->customMutations() as $mutationServiceId) {
                    $this->assertMutationServiceIsTagged(
                        $mutationServiceId,
                        $mutationControllerIds,
                        $extensionSpec['class'],
                    );
                    $referencedMutationIds[$mutationServiceId] = true;
                }
            }
        }

        foreach ($inlinedAssociationExtensionsByDefinition as $inlinedExtensions) {
            foreach ($inlinedExtensions as $inlinedSpec) {
                $this->validateInlinedAssociationExtension($inlinedSpec['class'], $inlinedSpec['instance']);
            }
        }

        $this->validateMutationFieldNameUniqueness($container, array_keys($referencedMutationIds));

        $this->registerRegistryDefinition(
            $container,
            $exposureIds,
            array_column(array_merge(...array_values($extensionsByDefinition)), 'serviceId'),
            array_column(array_merge(...array_values($inlinedAssociationExtensionsByDefinition)), 'serviceId'),
        );
        $this->registerMutationControllerLocator($container, array_keys($referencedMutationIds));
    }

    /**
     * @param list<string> $mutationControllerIds
     * @param class-string<EntityExposure|EntityExposureExtension> $sourceClass
     */
    private function assertMutationServiceIsTagged(
        string $mutationServiceId,
        array $mutationControllerIds,
        string $sourceClass,
    ): void {
        if (in_array($mutationServiceId, $mutationControllerIds, true)) {
            return;
        }

        $surface = is_subclass_of($sourceClass, EntityExposureExtension::class) ? 'EntityExposureExtension' : 'EntityExposure';

        throw new LogicException(sprintf(
            '%s "%s" customMutations() references "%s" but no service with that id is tagged %s. '
            . 'Mutation controller services must implement %s so they pick up the tag automatically via autoconfiguration.',
            $surface,
            $sourceClass,
            $mutationServiceId,
            PickwareGraphqlBundle::MUTATION_CONTROLLER_TAG,
            MutationController::class,
        ));
    }

    /**
     * Duplicate mutation field names must fail at container compile time,
     * not at request-time schema building. Reflects every
     * referenced controller once, builds the field-name map, and fails
     * with both source locations on collisions. The runtime collection
     * step (see {@see SchemaBuilder::collectMutationFields()})
     * therefore becomes a flat merge with no validation.
     *
     * @param list<string> $mutationServiceIds
     */
    private function validateMutationFieldNameUniqueness(ContainerBuilder $container, array $mutationServiceIds): void
    {
        /** @var array<string, array{class: string, method: string}> $seen */
        $seen = [];
        foreach ($mutationServiceIds as $serviceId) {
            $definition = $container->findDefinition($serviceId);
            $class = $definition->getClass();
            if ($class === null) {
                continue;
            }
            $reflection = new ReflectionClass($class);
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $attributes = $method->getAttributes(Mutation::class);
                if ($attributes === []) {
                    continue;
                }
                $mutationAttribute = $attributes[0]->newInstance();
                $fieldName = $mutationAttribute->getName() ?? $method->name;
                if (isset($seen[$fieldName])) {
                    throw new LogicException(sprintf(
                        'Duplicate GraphQL mutation field "%s" — declared by both %s::%s() and %s::%s(). '
                        . 'Mutation field names must be globally unique across all MutationController services.',
                        $fieldName,
                        $seen[$fieldName]['class'],
                        $seen[$fieldName]['method'],
                        $class,
                        $method->name,
                    ));
                }
                $seen[$fieldName] = [
                    'class' => $class,
                    'method' => $method->name,
                ];
            }
        }
    }

    /**
     * @param list<string> $serviceIds
     * @param class-string $expectedInterface
     * @return array<string, class-string>
     */
    private function resolveTaggedClasses(
        ContainerBuilder $container,
        array $serviceIds,
        string $expectedInterface,
    ): array {
        $classes = [];
        foreach ($serviceIds as $serviceId) {
            $definition = $container->findDefinition($serviceId);
            $class = $definition->getClass();
            if ($class === null || !is_subclass_of($class, $expectedInterface)) {
                $tag = match ($expectedInterface) {
                    EntityExposure::class => PickwareGraphqlBundle::ENTITY_EXPOSURE_TAG,
                    InlinedAssociationExposureExtension::class => PickwareGraphqlBundle::INLINED_ASSOCIATION_EXTENSION_TAG,
                    default => PickwareGraphqlBundle::ENTITY_EXPOSURE_EXTENSION_TAG,
                };

                throw new LogicException(sprintf(
                    'Service "%s" tagged as %s must implement %s.',
                    $serviceId,
                    $tag,
                    $expectedInterface,
                ));
            }

            $classes[$serviceId] = $class;
        }

        return $classes;
    }

    /**
     * @param array<string, class-string<EntityExposure>> $exposureClasses
     * @return array<class-string<EntityDefinition<Entity>>, array{serviceId: string, class: class-string<EntityExposure>, instance: EntityExposure}>
     */
    private function collectExposures(array $exposureClasses): array
    {
        $byDefinition = [];
        foreach ($exposureClasses as $serviceId => $class) {
            $instance = $this->instantiateExposure($class);
            $definition = $instance->definition();

            if (!is_subclass_of($definition, EntityDefinition::class)) {
                throw new LogicException(sprintf(
                    'EntityExposure "%s" returned non-EntityDefinition class "%s" from definition().',
                    $class,
                    $definition,
                ));
            }

            if (isset($byDefinition[$definition])) {
                throw new LogicException(sprintf(
                    'Multiple EntityExposure services target %s: "%s" and "%s". '
                    . 'Cross-bundle field contributions must use EntityExposureExtension instead.',
                    $definition,
                    $byDefinition[$definition]['class'],
                    $class,
                ));
            }

            $byDefinition[$definition] = [
                'serviceId' => $serviceId,
                'class' => $class,
                'instance' => $instance,
            ];
        }

        return $byDefinition;
    }

    /**
     * @param array<string, class-string<EntityExposureExtension>> $extensionClasses
     * @return array<class-string<EntityDefinition<Entity>>, list<array{serviceId: string, class: class-string<EntityExposureExtension>, instance: EntityExposureExtension}>>
     */
    private function collectExtensions(array $extensionClasses): array
    {
        $byTargetDefinition = [];
        foreach ($extensionClasses as $serviceId => $class) {
            $instance = $this->instantiateExtension($class);
            $byTargetDefinition[$instance->targetDefinition()][] = [
                'serviceId' => $serviceId,
                'class' => $class,
                'instance' => $instance,
            ];
        }

        return $byTargetDefinition;
    }

    /**
     * @param array<string, class-string<InlinedAssociationExposureExtension>> $extensionClasses
     * @return array<class-string<EntityDefinition<Entity>>, list<array{serviceId: string, class: class-string<InlinedAssociationExposureExtension>, instance: InlinedAssociationExposureExtension}>>
     */
    private function collectInlinedAssociationExtensions(array $extensionClasses): array
    {
        $byTargetDefinition = [];
        foreach ($extensionClasses as $serviceId => $class) {
            $instance = $this->instantiateInlinedAssociationExtension($class);
            $byTargetDefinition[$instance->targetDefinition()][] = [
                'serviceId' => $serviceId,
                'class' => $class,
                'instance' => $instance,
            ];
        }

        return $byTargetDefinition;
    }

    /**
     * @param array<class-string<EntityDefinition<Entity>>, list<array{serviceId: string, class: class-string, instance: object}>> $extensionsByTargetDefinition
     * @return array<class-string, class-string<EntityDefinition<Entity>>>
     */
    private function targetDefinitionsByExtensionClass(array $extensionsByTargetDefinition): array
    {
        $targetDefinitions = [];
        foreach ($extensionsByTargetDefinition as $targetDefinition => $extensions) {
            foreach ($extensions as $extension) {
                $targetDefinitions[$extension['class']] = $targetDefinition;
            }
        }

        return $targetDefinitions;
    }

    /**
     * @param class-string<EntityExposure> $class
     */
    private function instantiateExposure(string $class): EntityExposure
    {
        try {
            $reflection = new ReflectionClass($class);
            if ($reflection->getConstructor()?->getNumberOfRequiredParameters() > 0) {
                throw new LogicException(sprintf(
                    'EntityExposure "%s" must be instantiable without constructor arguments '
                    . 'so the compiler pass can read its declarations.',
                    $class,
                ));
            }

            /** @var EntityExposure $instance */
            $instance = $reflection->newInstance();

            return $instance;
        } catch (ReflectionException $e) {
            throw new LogicException(sprintf(
                'EntityExposure "%s" could not be instantiated: %s',
                $class,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    /**
     * @param class-string<EntityExposureExtension> $class
     */
    private function instantiateExtension(string $class): EntityExposureExtension
    {
        try {
            $reflection = new ReflectionClass($class);
            if ($reflection->getConstructor()?->getNumberOfRequiredParameters() > 0) {
                throw new LogicException(sprintf(
                    'EntityExposureExtension "%s" must be instantiable without constructor arguments '
                    . 'so the compiler pass can read its declarations.',
                    $class,
                ));
            }

            /** @var EntityExposureExtension $instance */
            $instance = $reflection->newInstance();

            return $instance;
        } catch (ReflectionException $e) {
            throw new LogicException(sprintf(
                'EntityExposureExtension "%s" could not be instantiated: %s',
                $class,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    /**
     * @param class-string<InlinedAssociationExposureExtension> $class
     */
    private function instantiateInlinedAssociationExtension(string $class): InlinedAssociationExposureExtension
    {
        try {
            $reflection = new ReflectionClass($class);
            if ($reflection->getConstructor()?->getNumberOfRequiredParameters() > 0) {
                throw new LogicException(sprintf(
                    'InlinedAssociationExposureExtension "%s" must be instantiable without constructor arguments '
                    . 'so the compiler pass can read its declarations.',
                    $class,
                ));
            }

            /** @var InlinedAssociationExposureExtension $instance */
            $instance = $reflection->newInstance();

            return $instance;
        } catch (ReflectionException $e) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" could not be instantiated: %s',
                $class,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    /**
     * @param class-string<EntityExposure> $class
     */
    private function validateExposureFieldOverrides(string $class, EntityExposure $instance): void
    {
        foreach ($instance->fieldOverrides() as $field => $resolver) {
            if (!$resolver instanceof FieldResolver) {
                throw new LogicException(sprintf(
                    'EntityExposure "%s" field override for "%s" must implement %s.',
                    $class,
                    $field,
                    FieldResolver::class,
                ));
            }
        }
    }

    /**
     * Enforces the contract documented on
     * {@see EntityExposure::allowListFields()}: deny-list and allow-list
     * mode are mutually exclusive, and any per-field configuration that
     * names a scalar must reference a property the allow-list actually
     * exposes (otherwise the configuration is silently dead code).
     *
     * @param class-string<EntityExposure> $class
     */
    private function validateAllowListFieldsConsistency(string $class, EntityExposure $instance): void
    {
        $allowList = $instance->allowListFields();
        if ($allowList === null) {
            return;
        }

        if ($instance->hiddenFields() !== []) {
            throw new LogicException(sprintf(
                'EntityExposure "%s" declares both allowListFields() and hiddenFields(). '
                . 'The two modes are mutually exclusive: pick allow-list to pin a public surface, '
                . 'or deny-list to drop individual fields.',
                $class,
            ));
        }

        $allowed = array_flip($allowList);
        foreach (['deprecatedFields', 'fieldOverrides'] as $methodName) {
            /** @var array<string, mixed> $entries */
            $entries = $instance->{$methodName}();
            foreach (array_keys($entries) as $field) {
                if (!isset($allowed[$field])) {
                    throw new LogicException(sprintf(
                        'EntityExposure "%s" %s() references "%s" but allowListFields() does not expose it. '
                        . 'Either add the field to allowListFields() or drop the %s() entry.',
                        $class,
                        $methodName,
                        $field,
                        $methodName,
                    ));
                }
            }
        }
    }

    /**
     * Validates an {@see InlinedAssociationExposureExtension} in isolation:
     * an entity definition to inline, consistent allow-list / hidden-list
     * usage and a non-empty association property name. The DAL-aware checks
     * (single-cardinality association, field collisions after prefixing)
     * are deferred to {@see SchemaBlueprintCompiler} because the DAL
     * metadata is not available at container-compile time.
     *
     * An empty {@see InlinedAssociationExposureExtension::fieldNamePrefix()}
     * is accepted; the DAL-aware collision pass guarantees the resulting
     * surface still cannot clobber the owning type's scalars.
     *
     * @param class-string<InlinedAssociationExposureExtension> $class
     */
    private function validateInlinedAssociationExtension(string $class, InlinedAssociationExposureExtension $instance): void
    {
        if (!is_subclass_of($instance->definition(), EntityDefinition::class)) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" returned non-EntityDefinition class "%s" from definition().',
                $class,
                $instance->definition(),
            ));
        }

        if (trim($instance->associationPropertyName()) === '') {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" returned an empty associationPropertyName(). '
                . 'The property name on the target definition pointing at the inlined entity is required.',
                $class,
            ));
        }

        $allowList = $instance->allowListFields();
        if ($allowList === null) {
            return;
        }

        if ($instance->hiddenFields() !== []) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" declares both allowListFields() and hiddenFields(). '
                . 'The two modes are mutually exclusive: pick allow-list to pin a public surface, '
                . 'or deny-list to drop individual fields.',
                $class,
            ));
        }

        $allowed = array_flip($allowList);
        foreach (array_keys($instance->deprecatedFields()) as $field) {
            if (!isset($allowed[$field])) {
                throw new LogicException(sprintf(
                    'InlinedAssociationExposureExtension "%s" deprecatedFields() references "%s" but allowListFields() does not expose it. '
                    . 'Either add the field to allowListFields() or drop the deprecatedFields() entry.',
                    $class,
                    $field,
                ));
            }
        }
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definition
     * @param array{serviceId: string, class: class-string<EntityExposure>, instance: EntityExposure} $exposureSpec
     * @param list<array{serviceId: string, class: class-string<EntityExposureExtension>, instance: EntityExposureExtension}> $extensions
     * @param list<array{serviceId: string, class: class-string<InlinedAssociationExposureExtension>, instance: InlinedAssociationExposureExtension}> $inlinedAssociationExtensions
     */
    private function validateNoNameCollisions(
        string $definition,
        array $exposureSpec,
        array $extensions,
        array $inlinedAssociationExtensions = [],
    ): void {
        $owner = $exposureSpec['instance'];
        $sources = [];

        foreach (array_keys($owner->fieldOverrides()) as $field) {
            $sources[$field][] = $exposureSpec['class'];
        }
        foreach ($owner->flattenExtensions() as $extensionClass) {
            $sources['flatten:' . $extensionClass][] = $exposureSpec['class'];
        }
        // Owner-contributed synthetic scalars share the same GraphQL-name
        // namespace as fieldOverrides() and any extension's addedScalarFields(),
        // so they must be checked here too. The compiler pass rejects an
        // owner that declares the same name twice (own override + own added)
        // and an owner that collides with one of its extensions.
        foreach ($owner->addedScalarFields() as $addedScalarField) {
            $sources[$addedScalarField->graphqlName][] = $exposureSpec['class'];
        }

        foreach ($extensions as $extensionSpec) {
            $extension = $extensionSpec['instance'];
            foreach (array_keys($extension->fieldOverrides()) as $field) {
                $sources[$field][] = $extensionSpec['class'];
            }
            foreach ($extension->flattenExtensions() as $extensionClass) {
                $sources['flatten:' . $extensionClass][] = $extensionSpec['class'];
            }
            // a brand-new scalar field declared by `addedScalarFields()`
            // shares the same GraphQL-name namespace as `fieldOverrides()`, so
            // they collide on the same key. The runtime collision check is
            // structurally identical to the existing override merge.
            foreach ($extension->addedScalarFields() as $addedScalarField) {
                $sources[$addedScalarField->graphqlName][] = $extensionSpec['class'];
            }
        }

        // Two inlined association extensions cannot share the same association+prefix combination on the same
        // target, because the resulting set of inlined fields would collide pairwise. Post-prefix collisions
        // against owner-declared / extension-declared fields are detected later by SchemaBlueprintCompiler when
        // the DAL is available; container-compile time only catches what is visible without the DAL.
        foreach ($inlinedAssociationExtensions as $inlinedSpec) {
            $inlined = $inlinedSpec['instance'];
            $key = sprintf('inlined:%s|%s', $inlined->associationPropertyName(), $inlined->fieldNamePrefix());
            $sources[$key][] = $inlinedSpec['class'];
        }

        foreach ($sources as $field => $declaringClasses) {
            if (count($declaringClasses) > 1) {
                throw new LogicException(sprintf(
                    'GraphQL type for %s has duplicate declarations for "%s": %s. '
                    . 'Each field may be declared at most once across the owner exposure and its extensions.',
                    $definition,
                    $field,
                    implode(', ', $declaringClasses),
                ));
            }
        }
    }

    /**
     * @param list<string> $exposureIds
     * @param list<string> $extensionIds
     * @param list<string> $inlinedAssociationExtensionIds
     */
    private function registerRegistryDefinition(
        ContainerBuilder $container,
        array $exposureIds,
        array $extensionIds,
        array $inlinedAssociationExtensionIds,
    ): void {
        $factory = new Definition(EntityExposureRegistryFactory::class);
        $factory->setArguments([
            array_map(static fn(string $id): Reference => new Reference($id), $exposureIds),
            array_map(static fn(string $id): Reference => new Reference($id), $extensionIds),
            array_map(static fn(string $id): Reference => new Reference($id), $inlinedAssociationExtensionIds),
        ]);
        $factory->setPublic(false);
        $container->setDefinition(EntityExposureRegistryFactory::class, $factory);

        $registry = new Definition(EntityExposureRegistry::class);
        $registry->setFactory([new Reference(EntityExposureRegistryFactory::class), 'build']);
        $registry->setPublic(false);
        $container->setDefinition(EntityExposureRegistry::class, $registry);
    }

    /**
     * @param list<string> $mutationServiceIds
     */
    private function registerMutationControllerLocator(ContainerBuilder $container, array $mutationServiceIds): void
    {
        $serviceMap = [];
        foreach ($mutationServiceIds as $serviceId) {
            $serviceMap[$serviceId] = new Reference($serviceId);
        }

        $serviceLocator = new Definition(ServiceLocator::class);
        $serviceLocator->setArguments([$serviceMap]);
        $serviceLocator->addTag('container.service_locator');
        $serviceLocator->setPublic(false);
        $serviceLocatorId = MutationControllerLocator::class . '.locator';
        $container->setDefinition($serviceLocatorId, $serviceLocator);

        $locator = new Definition(MutationControllerLocator::class);
        $locator->setArguments([new Reference($serviceLocatorId)]);
        $locator->setPublic(false);
        $container->setDefinition(MutationControllerLocator::class, $locator);
    }
}
