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
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Pickware\GraphqlBundle\FeatureFlag\GatedByDevelopmentFeatureFlag;
use Pickware\GraphqlBundle\Pagination\DefaultSortResolver;
use Pickware\GraphqlBundle\Pagination\KeysetSpecResolver;
use Pickware\GraphqlBundle\Schema\AssociationFieldMapper;
use Pickware\GraphqlBundle\Schema\DalFieldMapper;
use Pickware\GraphqlBundle\Schema\GraphQLTypeNameResolver;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\PhpStandardLibrary\Collection\Map;
use ReflectionClass;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Extension as ExtensionFlag;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;

/**
 * Walks every registered {@see EntityExposure} and produces a
 * fully-resolved {@see SchemaBlueprint} that the runtime
 * {@see SchemaBuilder} can consume
 * without touching the DAL again.
 *
 * Mirrors the field-classification rules of {@see DalFieldMapper} and {@see AssociationFieldMapper} so a cache hit
 * produces byte-identical schemas to a cold compile, which keeps the SDL snapshot test honest.
 *
 * Delegates the per-responsibility work to focused collaborators so this class
 * is purely orchestration:
 *  - {@see ScalarFieldCompiler} compiles scalar DAL fields and applies deprecations.
 *  - {@see AssociationCompiler} compiles DAL association fields.
 *  - {@see ExtensionAssembler} assembles extension contributions (flattened DAL
 *    extensions, added scalar fields, inlined associations).
 */
final class SchemaBlueprintCompiler
{
    public function __construct(
        private readonly EntityExposureRegistry $registry,
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly GraphQLTypeNameResolver $typeNameResolver,
        private readonly ScalarFieldCompiler $scalarFieldCompiler,
        private readonly AssociationCompiler $associationCompiler,
        private readonly ExtensionAssembler $extensionAssembler,
    ) {}

    public function compile(): SchemaBlueprint
    {
        // First pass: resolve each exposed entity's published GraphQL type
        // name so foreign-key fields can be tagged with their target type
        // for Relay {@see GlobalId} encoding (read path) and decoding
        // (filter path).
        $typeNamesByDefinition = $this->collectTypeNamesByDefinition();

        $entities = [];
        foreach ($this->registry->exposures() as $exposure) {
            $entities[] = $this->compileExposure($exposure, $typeNamesByDefinition);
        }

        usort($entities, static fn(EntityBlueprint $a, EntityBlueprint $b): int => $a->typeName <=> $b->typeName);

        return new SchemaBlueprint(entities: $entities);
    }

    /**
     * @return Map<class-string<EntityDefinition<Entity>>, string>
     */
    private function collectTypeNamesByDefinition(): Map
    {
        /** @var Map<class-string<EntityDefinition<Entity>>, string> $map */
        $map = new Map();
        foreach ($this->registry->exposures() as $exposure) {
            $definition = $this->definitionInstanceRegistry->get($exposure->definition());
            $entityName = $definition->getEntityName();
            $map->set($exposure->definition(), $this->typeNameResolver->typeNameForEntity(
                $entityName,
                $exposure->typeName(),
            ));
        }

        return $map;
    }

    /**
     * @param Map<class-string<EntityDefinition<Entity>>, string> $typeNamesByDefinition
     */
    private function compileExposure(EntityExposure $exposure, Map $typeNamesByDefinition): EntityBlueprint
    {
        $definition = $this->definitionInstanceRegistry->get($exposure->definition());
        $this->assertSinglePrimaryKey($exposure, $definition);
        $entityName = $definition->getEntityName();
        $typeName = $this->typeNameResolver->typeNameForEntity($entityName, $exposure->typeName());
        $hiddenFields = $exposure->hiddenFields();
        $allowListFields = $exposure->allowListFields();
        $nonFilterable = $exposure->nonFilterableFields();
        // DAL EntityExtension contributions are excluded from the
        // schema by default to keep bundle ownership boundaries intact. An
        // owner exposure or any registered EntityExposureExtension can opt
        // them back in by listing the extension class in flattenExtensions().
        $flattenedExtensionProperties = $this->extensionAssembler->collectFlattenedExtensionPropertyNames($exposure);

        $scalarFields = [];
        $associationFields = [];

        foreach ($definition->getFields() as $field) {
            $propertyName = $field->getPropertyName();
            if (in_array($propertyName, $hiddenFields, true)) {
                continue;
            }
            if ($field->is(ExtensionFlag::class) && !isset($flattenedExtensionProperties[$propertyName])) {
                continue;
            }

            if ($field instanceof AssociationField) {
                $association = $this->associationCompiler->compile($field, $definition);
                if ($association !== null) {
                    $associationFields[] = $association;
                }

                continue;
            }

            // Scalar-only allow-list: when set, every scalar that is not
            // explicitly listed is dropped, so the published surface is
            // pinned regardless of new DAL columns shipped upstream. The
            // allow-list does not touch associations (governed by exposure
            // existence) or `addedScalarFields()` (a separate code path).
            if ($allowListFields !== null && !in_array($propertyName, $allowListFields, true)) {
                continue;
            }

            $scalar = $this->scalarFieldCompiler->compile(
                $field,
                $definition,
                in_array($propertyName, $nonFilterable, true),
                $typeNamesByDefinition,
            );
            if ($scalar !== null) {
                $scalarFields[] = $scalar;
            }
        }

        $renamedFields = $this->extensionAssembler->collectRenamedFields($exposure);
        $scalarFields = $this->scalarFieldCompiler->applyRenames($scalarFields, $renamedFields);
        $associationFields = $this->associationCompiler->applyRenames($associationFields, $renamedFields);
        $scalarFields = $this->applyDeprecations($scalarFields, $exposure->deprecatedFields());

        $eagerLoadAssociations = $exposure->eagerLoadAssociations();
        $added = $this->extensionAssembler->collectAddedScalarFields($exposure, $eagerLoadAssociations);
        foreach ($added['fields'] as $addedField) {
            $scalarFields[] = $addedField;
        }
        $eagerLoadAssociations = $added['eagerLoadAssociations'];

        $inlined = $this->extensionAssembler->collectInlinedAssociationFields(
            $exposure,
            $definition,
            $typeNamesByDefinition,
            $eagerLoadAssociations,
        );
        foreach ($inlined['fields'] as $inlinedField) {
            $scalarFields[] = $inlinedField;
        }
        $inlinedAssociationFields = $inlined['specs'];
        $eagerLoadAssociations = $inlined['eagerLoadAssociations'];

        $connections = $this->extensionAssembler->collectAddedConnectionFields($exposure, $eagerLoadAssociations);
        $addedConnectionFields = $connections['specs'];
        $eagerLoadAssociations = $connections['eagerLoadAssociations'];

        $addedToOneAssociationFields = [];
        foreach ($exposure->addedToOneAssociationFields() as $addedToOneAssociationField) {
            $addedToOneAssociationFields[] = new AddedToOneAssociationFieldSpec(
                graphqlName: $addedToOneAssociationField->getGraphqlName(),
                targetEntityName: $addedToOneAssociationField->getTargetEntityName(),
            );
            foreach ($addedToOneAssociationField->getEagerLoad() as $association) {
                if (!in_array($association, $eagerLoadAssociations, true)) {
                    $eagerLoadAssociations[] = $association;
                }
            }
        }

        // Per-field version metadata is applied last so it covers DAL-derived,
        // exposure-added, and inlined-association fields uniformly. Lookups use
        // the GraphQL field name, which is the only name visible to clients.
        $fieldSinceVersions = $exposure->fieldSinceVersions();
        $fieldRemovedInVersions = $exposure->fieldRemovedInVersions();
        $this->assertFieldVersionsTargetScalars(
            $scalarFields,
            $associationFields,
            $fieldSinceVersions,
            $fieldRemovedInVersions,
            $exposure,
            $typeName,
        );
        $scalarFields = $this->scalarFieldCompiler->applyFieldVersions(
            $scalarFields,
            $fieldSinceVersions,
            $fieldRemovedInVersions,
        );

        // Shopware reorders DAL fields between versions, and the published schema must not follow.
        usort($scalarFields, static fn(FieldBlueprint $a, FieldBlueprint $b): int => ($a->graphqlName !== 'id') <=> ($b->graphqlName !== 'id') ?: strcmp($a->graphqlName, $b->graphqlName));

        $this->assertNoScalarFieldNameCollisions($scalarFields, $exposure, $typeName);
        $this->assertNoConnectionFieldNameCollisions($scalarFields, $associationFields, $addedConnectionFields, $exposure, $typeName);
        $this->assertNoToOneAssociationFieldNameCollisions($scalarFields, $associationFields, $addedConnectionFields, $addedToOneAssociationFields, $exposure, $typeName);
        $hiddenFieldsByDeployment = $this->collectHiddenFieldsByDeployment(
            array_merge($scalarFields, $associationFields, $addedConnectionFields),
            $addedToOneAssociationFields,
            $exposure,
            $typeName,
        );

        $entitySinceVersion = $exposure->sinceVersion();
        $entityRemovedInVersion = $exposure->removedInVersion();

        $listFieldName = $exposure->listName() ?? (lcfirst($typeName) . 's');

        $availableDalPropertyNames = [];
        foreach ($definition->getFields() as $definitionField) {
            $availableDalPropertyNames[] = $definitionField->getPropertyName();
        }
        $defaultSort = (new DefaultSortResolver())->resolve($availableDalPropertyNames, $exposure->defaultSort());

        $keysetSort = (new KeysetSpecResolver())->resolve($availableDalPropertyNames, $exposure->keysetSort());
        if ($keysetSort === null) {
            throw new LogicException(sprintf(
                'Entity exposure %s for type "%s" has no usable keyset sort: it neither declares one via keysetSort() nor exposes the default `createdAt` and `id` fields.',
                $exposure::class,
                $typeName,
            ));
        }
        $this->assertKeysetSortColumnsExist($keysetSort, $definition, $exposure, $typeName);

        $exposureClass = new ReflectionClass($exposure);
        $featureFlag = GatedByDevelopmentFeatureFlag::findFeatureFlagOn($exposureClass);
        if ($featureFlag !== null && ($entitySinceVersion !== null || $entityRemovedInVersion !== null)) {
            throw new LogicException(sprintf(
                'Entity exposure %s for type "%s" is gated by the development feature flag "%s", which already limits it '
                . 'to the floating unstable API version. Remove its sinceVersion() and removedInVersion(), or the flag.',
                $exposure::class,
                $typeName,
                $featureFlag->name,
            ));
        }

        return new EntityBlueprint(
            exposureClass: $exposure::class,
            definitionClass: $exposure->definition(),
            entityName: $entityName,
            typeName: $typeName,
            scalarFields: $scalarFields,
            associationFields: $associationFields,
            eagerLoadAssociations: $eagerLoadAssociations,
            defaultSort: $defaultSort,
            readAccessScopes: array_values($exposure->readAccessScopes()),
            keysetSort: $keysetSort,
            listFieldName: $listFieldName,
            inlinedAssociationFields: $inlinedAssociationFields,
            addedConnectionFields: $addedConnectionFields,
            addedToOneAssociationFields: $addedToOneAssociationFields,
            sinceVersion: $entitySinceVersion,
            removedInVersion: $entityRemovedInVersion,
            hiddenInDeployments: array_values(array_filter(
                GraphQlDeployment::cases(),
                static fn(GraphQlDeployment $deployment): bool => $deployment->hides($exposureClass),
            )),
            hiddenFieldsByDeployment: $hiddenFieldsByDeployment,
            featureFlag: $featureFlag,
        );
    }

    /**
     * Unions what the exposure and every extension of its type hide per deployment, and rejects a name the type does
     * not have, so a typo or a renamed field cannot silently leave a field published.
     *
     * @param list<FieldBlueprint|AssociationBlueprint|AddedConnectionFieldSpec> $fields
     * @param list<AddedToOneAssociationFieldSpec> $toOneFields
     * @return array<string, list<string>>
     */
    private function collectHiddenFieldsByDeployment(
        array $fields,
        array $toOneFields,
        EntityExposure $exposure,
        string $typeName,
    ): array {
        $fieldNames = array_map(
            static fn(FieldBlueprint|AssociationBlueprint|AddedConnectionFieldSpec $field): string => $field->graphqlName,
            $fields,
        );
        foreach ($toOneFields as $toOneField) {
            $fieldNames[] = $toOneField->getGraphqlName();
        }

        $hiddenFieldsByDeployment = [];
        foreach (GraphQlDeployment::cases() as $deployment) {
            $hiddenFieldNames = $exposure->hiddenFieldsIn($deployment);
            foreach ($this->registry->extensionsFor($exposure->definition()) as $extension) {
                $hiddenFieldNames = array_merge($hiddenFieldNames, $extension->hiddenFieldsIn($deployment));
            }
            foreach ($hiddenFieldNames as $hiddenFieldName) {
                if ($hiddenFieldName === 'id') {
                    throw new LogicException(sprintf(
                        'Entity exposure %s for type \'%s\' hides the field \'id\' in the deployment \'%s\', '
                        . 'but the generated Relay ID field cannot be hidden.',
                        $exposure::class,
                        $typeName,
                        $deployment->value,
                    ));
                }
                if (!in_array($hiddenFieldName, $fieldNames, true)) {
                    throw new LogicException(sprintf(
                        'Entity exposure %s for type \'%s\' hides the field \'%s\' in the deployment \'%s\', '
                        . 'but the type has no such field.',
                        $exposure::class,
                        $typeName,
                        $hiddenFieldName,
                        $deployment->value,
                    ));
                }
            }
            if ($hiddenFieldNames !== []) {
                $hiddenFieldsByDeployment[$deployment->value] = array_values(array_unique($hiddenFieldNames));
            }
        }

        return $hiddenFieldsByDeployment;
    }

    /**
     * Nullability is intentionally NOT validated here: the DAL `Required` flag only governs write
     * validation and several shipped keyset specs sort on nullable columns (e.g. `Batch.number`).
     * NULL boundary values are instead handled by the NULL-aware {@see KeysetPredicateBuilder}.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function assertKeysetSortColumnsExist(
        KeysetSpec $keysetSort,
        EntityDefinition $definition,
        EntityExposure $exposure,
        string $typeName,
    ): void {
        foreach ($keysetSort->columns as $column) {
            if ($definition->getFields()->get($column->field) === null) {
                throw new LogicException(sprintf(
                    'Entity exposure %s for type "%s" declares keyset sort column "%s" which does not exist on the entity definition.',
                    $exposure::class,
                    $typeName,
                    $column->field,
                ));
            }
        }
    }

    /**
     * Detects duplicate `graphqlName`s across owner / extension / inlined scalar fields and fails loudly with
     * both source names. The compiler pass already detects collisions among declared (non-DAL-derived) entries
     * at container-compile time; this DAL-aware pass catches the cases that only become visible once the DAL is
     * bootstrapped (e.g. an inlined prefix that collides with an owner DAL scalar).
     *
     * @param list<FieldBlueprint> $scalarFields
     */
    private function assertNoScalarFieldNameCollisions(array $scalarFields, EntityExposure $exposure, string $typeName): void
    {
        $seen = [];
        foreach ($scalarFields as $field) {
            if (isset($seen[$field->graphqlName])) {
                throw new LogicException(sprintf(
                    'Entity exposure %s for type "%s" produces duplicate scalar field "%s" after applying owner, extension and inlined-association contributions. '
                    . 'Pick a different inlined-association prefix or hide the colliding field.',
                    $exposure::class,
                    $typeName,
                    $field->graphqlName,
                ));
            }
            $seen[$field->graphqlName] = true;
        }
    }

    /**
     * Added connection fields share the type's GraphQL-name namespace with
     * scalar and association fields, so a connection name must not collide
     * with either. Caught here at cache-warm time (DAL-aware), mirroring
     * {@see assertNoScalarFieldNameCollisions()}.
     *
     * @param list<FieldBlueprint> $scalarFields
     * @param list<AssociationBlueprint> $associationFields
     * @param list<AddedConnectionFieldSpec> $connectionFields
     */
    private function assertNoConnectionFieldNameCollisions(
        array $scalarFields,
        array $associationFields,
        array $connectionFields,
        EntityExposure $exposure,
        string $typeName,
    ): void {
        if ($connectionFields === []) {
            return;
        }

        $seen = [];
        foreach ($scalarFields as $field) {
            $seen[$field->graphqlName] = 'scalar';
        }
        foreach ($associationFields as $field) {
            $seen[$field->graphqlName] = 'association';
        }

        foreach ($connectionFields as $field) {
            if (isset($seen[$field->graphqlName])) {
                throw new LogicException(sprintf(
                    'Entity exposure %s for type "%s" produces duplicate field "%s": an added connection field collides with a %s field. '
                    . 'Pick a different connection field name.',
                    $exposure::class,
                    $typeName,
                    $field->graphqlName,
                    $seen[$field->graphqlName],
                ));
            }
            $seen[$field->graphqlName] = 'connection';
        }
    }

    /**
     * @param list<FieldBlueprint> $scalarFields
     * @param list<AssociationBlueprint> $associationFields
     * @param list<AddedConnectionFieldSpec> $connectionFields
     * @param list<AddedToOneAssociationFieldSpec> $toOneFields
     */
    private function assertNoToOneAssociationFieldNameCollisions(
        array $scalarFields,
        array $associationFields,
        array $connectionFields,
        array $toOneFields,
        EntityExposure $exposure,
        string $typeName,
    ): void {
        if ($toOneFields === []) {
            return;
        }

        // Every type gets the generated Relay `id` field, even when the exposure hides the DAL `id` scalar.
        $seen = ['id' => 'generated Relay ID'];
        foreach ($scalarFields as $field) {
            $seen[$field->graphqlName] = 'scalar';
        }
        foreach ($associationFields as $field) {
            $seen[$field->graphqlName] = 'association';
        }
        foreach ($connectionFields as $field) {
            $seen[$field->graphqlName] = 'connection';
        }

        foreach ($toOneFields as $field) {
            if (isset($seen[$field->getGraphqlName()])) {
                throw new LogicException(sprintf(
                    'Entity exposure %s for type \'%s\' produces duplicate field \'%s\': an added to-one association field collides with a %s field. '
                    . 'Pick a different field name.',
                    $exposure::class,
                    $typeName,
                    $field->getGraphqlName(),
                    $seen[$field->getGraphqlName()],
                ));
            }
            $seen[$field->getGraphqlName()] = 'to-one';
        }
    }

    /**
     * Per-field version maps target scalar fields only — associations
     * (and inlined-association object groups) are not version-filterable.
     * Silent acceptance of a misdirected key would hide an authoring bug
     * for the lifetime of the cache, so reject it at compile time with
     * the bad key called out for both maps.
     *
     * @param list<FieldBlueprint> $scalarFields
     * @param list<AssociationBlueprint> $associationFields
     * @param array<string, GraphQlApiVersion> $sinceVersions
     * @param array<string, GraphQlApiVersion> $removedInVersions
     */
    private function assertFieldVersionsTargetScalars(
        array $scalarFields,
        array $associationFields,
        array $sinceVersions,
        array $removedInVersions,
        EntityExposure $exposure,
        string $typeName,
    ): void {
        if ($sinceVersions === [] && $removedInVersions === []) {
            return;
        }

        $scalarNames = [];
        foreach ($scalarFields as $field) {
            $scalarNames[$field->graphqlName] = true;
        }
        $associationNames = [];
        foreach ($associationFields as $field) {
            $associationNames[$field->graphqlName] = true;
        }

        foreach (['fieldSinceVersions' => $sinceVersions, 'fieldRemovedInVersions' => $removedInVersions] as $method => $map) {
            foreach (array_keys($map) as $graphqlName) {
                if (isset($scalarNames[$graphqlName])) {
                    continue;
                }
                if (isset($associationNames[$graphqlName])) {
                    $reason = sprintf('targets the association field "%s", which is not version-filterable', $graphqlName);
                } else {
                    $reason = sprintf('targets unknown GraphQL field "%s"', $graphqlName);
                }

                throw new LogicException(sprintf(
                    'Entity exposure %s for type "%s" has an invalid %s() entry: %s. '
                    . 'Per-field version metadata only applies to scalar fields.',
                    $exposure::class,
                    $typeName,
                    $method,
                    $reason,
                ));
            }
        }
    }

    /**
     * Thin delegate to {@see ScalarFieldCompiler::applyDeprecations()}, kept on
     * this class so existing call sites and patterns continue to find it on
     * the compiler that orchestrates the schema build.
     *
     * @param list<FieldBlueprint> $fields
     * @param array<string, string> $deprecations
     *
     * @return list<FieldBlueprint>
     */
    private function applyDeprecations(array $fields, array $deprecations): array
    {
        return $this->scalarFieldCompiler->applyDeprecations($fields, $deprecations);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function assertSinglePrimaryKey(EntityExposure $exposure, EntityDefinition $definition): void
    {
        // Composite-key entities are unsupported in v1. The shared `EntityQueryExecutor` refetches by
        // single primary key via `Criteria([$id])`, which cannot reconstruct the multi-column key from the
        // concatenated `getUniqueIdentifier()` string. Fail at cache-warm time so the broken exposure is
        // surfaced before any request hits production.
        //
        // The `VersionField` carrying `version_id` is part of the primary key on version-aware entities but is
        // not part of the entity's logical identity for our purposes — the DAL refetches version-aware rows by
        // `id` alone and uses the active context's version as the second key. We therefore ignore VersionFields
        // when counting "real" primary key columns.
        $primaryKeyFields = [];
        foreach ($definition->getFields() as $field) {
            if (!$field->is(PrimaryKey::class)) {
                continue;
            }
            if ($field instanceof VersionField) {
                continue;
            }
            $primaryKeyFields[] = $field->getPropertyName();
        }
        if (count($primaryKeyFields) > 1) {
            throw new LogicException(sprintf(
                'EntityExposure "%s" exposes "%s", which has a composite primary key (%s). '
                    . 'Composite-key entities cannot be exposed in GraphQL v1; use a custom resolver or '
                    . 'restructure the entity to use a single primary key.',
                $exposure::class,
                $definition->getEntityName(),
                implode(', ', $primaryKeyFields),
            ));
        }
    }
}
