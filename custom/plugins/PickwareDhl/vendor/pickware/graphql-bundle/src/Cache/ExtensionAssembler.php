<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use LogicException;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Pickware\PhpStandardLibrary\Collection\Map;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Extension as ExtensionFlag;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Assembles all schema contributions that come from
 * {@see EntityExposureExtension}s and
 * {@see InlinedAssociationExposureExtension}s rather than from the owner
 * exposure's own DAL walk:
 *
 *  - allowed DAL EntityExtension property names (flattenExtensions opt-in)
 *  - synthetic scalar fields contributed by addedScalarFields() on the owner
 *    and every registered extension, with their eager-load hints merged into
 *    the entity's eager-load association list
 *  - inlined-association scalar fields and matching runtime specs
 *
 * Keeps {@see SchemaBlueprintCompiler::compileExposure()} focused on
 * orchestration and final {@see EntityBlueprint} assembly.
 */
final class ExtensionAssembler
{
    public function __construct(
        private readonly EntityExposureRegistry $registry,
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly ScalarFieldCompiler $scalarFieldCompiler,
    ) {}

    /**
     * Compute the set of DAL property names that an owner exposure or any of
     * its {@see EntityExposureExtension}s have
     * explicitly opted in via {@see EntityExposure::flattenExtensions()} /
     * {@see EntityExposureExtension::flattenExtensions()}.
     *
     * Each declared {@see EntityExtension} class is instantiated and asked to
     * extend a fresh {@see FieldCollection}; the resulting property names are
     * the ones that survive the default-exclude filter on extension-flagged
     * fields.
     *
     * @return array<string, true>
     */
    public function collectFlattenedExtensionPropertyNames(EntityExposure $exposure): array
    {
        $declaredClasses = $exposure->flattenExtensions();
        foreach ($this->registry->extensionsFor($exposure->definition()) as $extension) {
            foreach ($extension->flattenExtensions() as $extensionClass) {
                $declaredClasses[] = $extensionClass;
            }
        }

        $allowed = [];
        foreach (array_unique($declaredClasses) as $extensionClass) {
            $instance = $this->instantiateEntityExtension($extensionClass);
            $collection = new FieldCollection();
            $instance->extendFields($collection);
            foreach ($collection as $field) {
                $allowed[$field->getPropertyName()] = true;
            }
        }

        return $allowed;
    }

    /**
     * Public GraphQL field names keyed by DAL property name, from the owner and from every extension of its type.
     *
     * @return array<string, string>
     */
    public function collectRenamedFields(EntityExposure $exposure): array
    {
        $renames = $exposure->renamedFields();
        foreach ($this->registry->extensionsFor($exposure->definition()) as $extension) {
            foreach ($extension->renamedFields() as $dalPropertyName => $graphqlName) {
                if (isset($renames[$dalPropertyName]) && $renames[$dalPropertyName] !== $graphqlName) {
                    throw new LogicException(sprintf(
                        'Field "%s" of entity exposure %s is renamed to both "%s" and "%s" (the latter by %s).',
                        $dalPropertyName,
                        $exposure::class,
                        $renames[$dalPropertyName],
                        $graphqlName,
                        $extension::class,
                    ));
                }
                $renames[$dalPropertyName] = $graphqlName;
            }
        }

        return $renames;
    }

    /**
     * Synthetic scalar fields contributed by the owner first, then by extensions, in registration order so SDL
     * output stays byte-stable. Synthetic fields have no DAL backing; their resolver is wired in by SchemaBuilder
     * at runtime. Eager-load hints declared on each AddedScalarField are unioned into the supplied
     * $eagerLoadAssociations so resolvers never lazy-load per row.
     *
     * @param list<string> $eagerLoadAssociations
     *
     * @return array{fields: list<FieldBlueprint>, eagerLoadAssociations: list<string>}
     */
    public function collectAddedScalarFields(EntityExposure $exposure, array $eagerLoadAssociations): array
    {
        $fields = [];
        foreach ($exposure->addedScalarFields() as $added) {
            $fields[] = new FieldBlueprint(
                graphqlName: $added->graphqlName,
                dalPropertyName: $added->graphqlName,
                kind: $added->kind,
                nonNull: $added->nonNull,
                filterable: $added->filterable,
                deprecationReason: $added->deprecationReason,
                enumClass: $added->enumClass,
                sinceVersion: $added->sinceVersion,
                removedInVersion: $added->removedInVersion,
                dalFilterPropertyName: $added->filterPropertyPath,
                outputObjectClass: $added->outputObjectClass,
            );
            foreach ($added->eagerLoad as $association) {
                if (!in_array($association, $eagerLoadAssociations, true)) {
                    $eagerLoadAssociations[] = $association;
                }
            }
        }
        foreach ($this->registry->extensionsFor($exposure->definition()) as $extension) {
            foreach ($extension->addedScalarFields() as $added) {
                $fields[] = new FieldBlueprint(
                    graphqlName: $added->graphqlName,
                    dalPropertyName: $added->graphqlName,
                    kind: $added->kind,
                    nonNull: $added->nonNull,
                    filterable: $added->filterable,
                    deprecationReason: $added->deprecationReason,
                    enumClass: $added->enumClass,
                    sinceVersion: $added->sinceVersion,
                    removedInVersion: $added->removedInVersion,
                    dalFilterPropertyName: $added->filterPropertyPath,
                    outputObjectClass: $added->outputObjectClass,
                );
                foreach ($added->eagerLoad as $association) {
                    if (!in_array($association, $eagerLoadAssociations, true)) {
                        $eagerLoadAssociations[] = $association;
                    }
                }
            }
        }

        return [
            'fields' => $fields,
            'eagerLoadAssociations' => $eagerLoadAssociations,
        ];
    }

    /**
     * To-many connection-field specs contributed by the owner first, then by extensions, in registration order so
     * SDL output stays byte-stable. The matching runtime resolvers stay on the declaring services and are wired in
     * by SchemaBuilder. Eager-load hints declared on each AddedConnectionField are unioned into the supplied
     * $eagerLoadAssociations so resolvers that read a parent association never lazy-load per row.
     *
     * @param list<string> $eagerLoadAssociations
     *
     * @return array{specs: list<AddedConnectionFieldSpec>, eagerLoadAssociations: list<string>}
     */
    public function collectAddedConnectionFields(EntityExposure $exposure, array $eagerLoadAssociations): array
    {
        $specs = [];
        foreach ($exposure->addedConnectionFields() as $added) {
            $specs[] = new AddedConnectionFieldSpec(
                graphqlName: $added->graphqlName,
                targetEntityName: $added->targetEntityName,
            );
            foreach ($added->eagerLoad as $association) {
                if (!in_array($association, $eagerLoadAssociations, true)) {
                    $eagerLoadAssociations[] = $association;
                }
            }
        }
        foreach ($this->registry->extensionsFor($exposure->definition()) as $extension) {
            foreach ($extension->addedConnectionFields() as $added) {
                $specs[] = new AddedConnectionFieldSpec(
                    graphqlName: $added->graphqlName,
                    targetEntityName: $added->targetEntityName,
                );
                foreach ($added->eagerLoad as $association) {
                    if (!in_array($association, $eagerLoadAssociations, true)) {
                        $eagerLoadAssociations[] = $association;
                    }
                }
            }
        }

        return [
            'specs' => $specs,
            'eagerLoadAssociations' => $eagerLoadAssociations,
        ];
    }

    /**
     * Walks every registered {@see InlinedAssociationExposureExtension} for the owner exposure and produces the
     * combined list of prefixed scalar fields, matching runtime specs and updated eager-load associations.
     *
     * @param EntityDefinition<Entity> $parentDefinition
     * @param Map<class-string<EntityDefinition<Entity>>, string> $typeNamesByDefinition
     * @param list<string> $eagerLoadAssociations
     *
     * @return array{
     *     fields: list<FieldBlueprint>,
     *     specs: list<InlinedAssociationFieldSpec>,
     *     eagerLoadAssociations: list<string>,
     * }
     */
    public function collectInlinedAssociationFields(
        EntityExposure $exposure,
        EntityDefinition $parentDefinition,
        Map $typeNamesByDefinition,
        array $eagerLoadAssociations,
    ): array {
        $fields = [];
        $specs = [];
        foreach ($this->registry->inlinedAssociationExtensionsFor($exposure->definition()) as $inlinedExtension) {
            $inlinedResult = $this->compileInlinedAssociationFields(
                $inlinedExtension,
                $parentDefinition,
                $typeNamesByDefinition,
            );
            foreach ($inlinedResult['fields'] as $field) {
                $fields[] = $field;
            }
            foreach ($inlinedResult['specs'] as $spec) {
                $specs[] = $spec;
            }
            if (!in_array($inlinedExtension->associationPropertyName(), $eagerLoadAssociations, true)) {
                $eagerLoadAssociations[] = $inlinedExtension->associationPropertyName();
            }
        }

        return [
            'fields' => $fields,
            'specs' => $specs,
            'eagerLoadAssociations' => $eagerLoadAssociations,
        ];
    }

    /**
     * Walks the inlined entity B's DAL fields and produces prefixed
     * scalar {@see FieldBlueprint}s plus matching runtime
     * {@see InlinedAssociationFieldSpec}s for the parent type A.
     *
     * Compile-time invariants enforced here (the container-compile-time
     * compiler pass cannot check them because the DAL is not bootstrapped):
     *  - {@see InlinedAssociationExposureExtension::associationPropertyName()}
     *    must reference a single-cardinality association on A
     *    (`OneToOneAssociationField` or `ManyToOneAssociationField`)
     *    whose reference definition equals
     *    {@see InlinedAssociationExposureExtension::definition()}.
     *
     * Every inlined scalar is forced to nullable because the association
     * itself may be `null` on a given parent row even if the underlying
     * B-side field is required.
     *
     * @param EntityDefinition<Entity> $parentDefinition
     * @param Map<class-string<EntityDefinition<Entity>>, string> $typeNamesByDefinition
     * @return array{fields: list<FieldBlueprint>, specs: list<InlinedAssociationFieldSpec>}
     */
    private function compileInlinedAssociationFields(
        InlinedAssociationExposureExtension $inlinedExtension,
        EntityDefinition $parentDefinition,
        Map $typeNamesByDefinition,
    ): array {
        $associationPropertyName = $inlinedExtension->associationPropertyName();
        $associationField = $parentDefinition->getField($associationPropertyName);
        if ($associationField === null) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" references association "%s" on %s but the parent definition has no such field.',
                $inlinedExtension::class,
                $associationPropertyName,
                $parentDefinition::class,
            ));
        }
        if (
            !$associationField instanceof OneToOneAssociationField
            && !$associationField instanceof ManyToOneAssociationField
        ) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" requires a single-cardinality association at "%s" on %s '
                . '(OneToOneAssociationField or ManyToOneAssociationField), got %s.',
                $inlinedExtension::class,
                $associationPropertyName,
                $parentDefinition::class,
                $associationField::class,
            ));
        }

        $expectedDefinitionClass = $inlinedExtension->definition();
        /** @var class-string<EntityDefinition<Entity>> $actualReferenceClass */
        $actualReferenceClass = get_class($associationField->getReferenceDefinition());
        if ($actualReferenceClass !== $expectedDefinitionClass) {
            throw new LogicException(sprintf(
                'InlinedAssociationExposureExtension "%s" declares definition() = %s but association "%s" on %s references %s.',
                $inlinedExtension::class,
                $expectedDefinitionClass,
                $associationPropertyName,
                $parentDefinition::class,
                $actualReferenceClass,
            ));
        }

        $sourceDefinition = $this->definitionInstanceRegistry->get($expectedDefinitionClass);
        $hiddenFields = $inlinedExtension->hiddenFields();
        $allowListFields = $inlinedExtension->allowListFields();
        $deprecations = $inlinedExtension->deprecatedFields();
        $renames = $inlinedExtension->renamedFields();
        $sinceVersions = $inlinedExtension->fieldSinceVersions();
        $removedInVersions = $inlinedExtension->fieldRemovedInVersions();
        $prefix = $inlinedExtension->fieldNamePrefix();

        $fields = [];
        $specs = [];
        foreach ($sourceDefinition->getFields() as $sourceField) {
            $sourcePropertyName = $sourceField->getPropertyName();
            if ($sourceField instanceof AssociationField) {
                continue;
            }
            if (in_array($sourcePropertyName, $hiddenFields, true)) {
                continue;
            }
            if ($allowListFields !== null && !in_array($sourcePropertyName, $allowListFields, true)) {
                continue;
            }
            if ($sourceField->is(ExtensionFlag::class)) {
                continue;
            }
            $scalar = $this->scalarFieldCompiler->compile($sourceField, $sourceDefinition, true, $typeNamesByDefinition);
            if ($scalar === null) {
                continue;
            }
            $scalar = $this->scalarFieldCompiler->applyRenames([$scalar], $renames)[0];

            $prefixedGraphqlName = $prefix === '' ? $scalar->graphqlName : $prefix . ucfirst($scalar->graphqlName);
            $deprecationReason = $deprecations[$prefixedGraphqlName] ?? $scalar->deprecationReason;
            $fields[] = new FieldBlueprint(
                graphqlName: $prefixedGraphqlName,
                // The synthetic dalPropertyName never reaches Entity::get():
                // SchemaBuilder injects an inlined-association resolver as a
                // field override keyed by this name.
                dalPropertyName: $prefixedGraphqlName,
                kind: $scalar->kind,
                // Forced nullable: even a Required B field is null when the association is unset on A.
                nonNull: false,
                // Filtering through an association is not supported by the auto-generated filter input.
                filterable: false,
                deprecationReason: $deprecationReason,
                enumClass: $scalar->enumClass,
                // The FK-to-GlobalId encoding is handled inside the inlined resolver itself,
                // not by EntityTypeBuilder's FkGlobalIdResolver branch.
                fkTargetTypeName: null,
                sinceVersion: $sinceVersions[$prefixedGraphqlName] ?? null,
                removedInVersion: $removedInVersions[$prefixedGraphqlName] ?? null,
            );
            $specs[] = new InlinedAssociationFieldSpec(
                graphqlName: $prefixedGraphqlName,
                associationPropertyName: $associationPropertyName,
                sourcePropertyName: $sourcePropertyName,
                kind: $scalar->kind,
                fkTargetTypeName: $scalar->fkTargetTypeName,
            );
        }

        return [
            'fields' => $fields,
            'specs' => $specs,
        ];
    }

    /**
     * @param class-string $extensionClass
     */
    private function instantiateEntityExtension(string $extensionClass): EntityExtension
    {
        if (!class_exists($extensionClass) || !is_subclass_of($extensionClass, EntityExtension::class)) {
            throw new LogicException(sprintf(
                'flattenExtensions() entry "%s" is not a Shopware DAL EntityExtension class.',
                $extensionClass,
            ));
        }

        // Shopware EntityExtensions are required to be no-arg-constructible
        // because the DAL kernel instantiates them the same way during
        // DefinitionInstanceRegistry boot. Mirror that contract here so a
        // misuse fails loudly at compile time instead of at request time.
        return new $extensionClass();
    }
}
