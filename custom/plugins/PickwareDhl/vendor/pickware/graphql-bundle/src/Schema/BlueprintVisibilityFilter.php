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

use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\SchemaBlueprint;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\GraphqlBundle\Version\GraphQlApiVersionWindow;

/**
 * Projects a fully-populated {@see SchemaBlueprint} (which carries
 * version metadata on every entity / field) into the slice visible to a
 * specific {@see GraphQlApiVersion} in a specific {@see GraphQlDeployment}
 * behind the given {@see FeatureFlagGates}.
 *
 * Filter rules:
 *
 *  - An entity is visible iff its own `(sinceVersion, removedInVersion)`
 *    window contains the requested version, it is not hidden in the
 *    requested deployment and its feature flag gate admits it. Hidden
 *    entities disappear from the schema entirely.
 *  - A scalar field on a visible entity is visible iff its own window
 *    contains the requested version. Hidden fields are dropped from the
 *    type and from the auto-generated `<EntityName>FilterInput`.
 *  - Any field the entity hides in the requested deployment is dropped,
 *    whatever its kind.
 *  - An association field pointing at an entity that is *not* visible
 *    in the requested version is dropped. The association is part of a
 *    closed graph — referencing an absent type would produce a
 *    `Unknown type` error at runtime.
 *  - A foreign-key scalar field whose `fkTargetTypeName` resolves to an
 *    entity that is not visible in the requested version loses its
 *    Relay-globalId mapping: the field stays as a plain `ID` scalar so
 *    clients can still read the raw UUID without referencing the absent
 *    target type.
 *  - Inlined-association field specs whose synthetic GraphQL field is
 *    no longer present in `scalarFields` (because it was filtered out)
 *    are dropped from the matching `inlinedAssociationFields` list to
 *    keep the two collections in sync.
 *
 * The filter is pure: it consumes a blueprint + version and produces a
 * new blueprint; the input is never mutated. The cost is O(entities +
 * fields per entity) and uses only scalar comparisons inside
 * {@see GraphQlApiVersion::compareTo()}, so the per-request overhead
 * remains negligible even for large schemas.
 */
final class BlueprintVisibilityFilter
{
    public function filter(
        SchemaBlueprint $blueprint,
        GraphQlApiVersion $version,
        GraphQlDeployment $deployment,
        FeatureFlagGates $featureFlagGates,
    ): SchemaBlueprint {
        $visibleTypeNames = [];
        $visibleEntityNames = [];
        foreach ($blueprint->entities as $entity) {
            if ($this->isEntityVisible($entity, $version, $deployment, $featureFlagGates)) {
                $visibleTypeNames[$entity->typeName] = true;
                $visibleEntityNames[$entity->entityName] = true;
            }
        }

        $filteredEntities = [];
        foreach ($blueprint->entities as $entity) {
            if (!isset($visibleTypeNames[$entity->typeName])) {
                continue;
            }
            $filteredEntities[] = $this->filterEntityFields(
                $entity,
                $version,
                $deployment,
                $visibleTypeNames,
                $visibleEntityNames,
            );
        }

        return new SchemaBlueprint(entities: $filteredEntities);
    }

    private function isEntityVisible(
        EntityBlueprint $entity,
        GraphQlApiVersion $version,
        GraphQlDeployment $deployment,
        FeatureFlagGates $featureFlagGates,
    ): bool {
        return $this->isVisible($entity->sinceVersion, $entity->removedInVersion, $version)
            && !in_array($deployment, $entity->hiddenInDeployments, true)
            && $featureFlagGates->admits($entity->featureFlag, $version);
    }

    /**
     * @param array<string, true> $visibleTypeNames
     * @param array<string, true> $visibleEntityNames
     */
    private function filterEntityFields(
        EntityBlueprint $entity,
        GraphQlApiVersion $version,
        GraphQlDeployment $deployment,
        array $visibleTypeNames,
        array $visibleEntityNames,
    ): EntityBlueprint {
        $hiddenFieldNames = array_flip($entity->hiddenFieldsByDeployment[$deployment->value] ?? []);

        $scalarFields = [];
        $keptScalarFieldNames = [];
        foreach ($entity->scalarFields as $field) {
            if (!$this->isVisible($field->sinceVersion, $field->removedInVersion, $version)) {
                continue;
            }
            if (isset($hiddenFieldNames[$field->graphqlName])) {
                continue;
            }
            $scalarFields[] = $this->demoteFkTargetIfHidden($field, $visibleTypeNames);
            $keptScalarFieldNames[$field->graphqlName] = true;
        }

        $associationFields = [];
        foreach ($entity->associationFields as $association) {
            if (!isset($visibleEntityNames[$association->targetEntityName])) {
                continue;
            }
            if (isset($hiddenFieldNames[$association->graphqlName])) {
                continue;
            }
            $associationFields[] = $association;
        }

        $inlinedAssociationFields = [];
        foreach ($entity->inlinedAssociationFields as $spec) {
            if (!isset($keptScalarFieldNames[$spec->graphqlName])) {
                continue;
            }
            $inlinedAssociationFields[] = $spec;
        }

        // Added connection fields point at another exposed type; drop one whose target type is not
        // visible in this version, mirroring how associations to invisible targets are dropped.
        $addedConnectionFields = [];
        foreach ($entity->addedConnectionFields as $spec) {
            if (!isset($visibleEntityNames[$spec->targetEntityName])) {
                continue;
            }
            if (isset($hiddenFieldNames[$spec->graphqlName])) {
                continue;
            }
            $addedConnectionFields[] = $spec;
        }

        $addedToOneAssociationFields = [];
        foreach ($entity->addedToOneAssociationFields as $spec) {
            if (!isset($visibleEntityNames[$spec->getTargetEntityName()])) {
                continue;
            }
            if (isset($hiddenFieldNames[$spec->getGraphqlName()])) {
                continue;
            }
            $addedToOneAssociationFields[] = $spec;
        }

        return new EntityBlueprint(
            exposureClass: $entity->exposureClass,
            definitionClass: $entity->definitionClass,
            entityName: $entity->entityName,
            typeName: $entity->typeName,
            scalarFields: $scalarFields,
            associationFields: $associationFields,
            eagerLoadAssociations: $entity->eagerLoadAssociations,
            defaultSort: $entity->defaultSort,
            readAccessScopes: $entity->readAccessScopes,
            keysetSort: $entity->keysetSort,
            listFieldName: $entity->listFieldName,
            inlinedAssociationFields: $inlinedAssociationFields,
            addedConnectionFields: $addedConnectionFields,
            addedToOneAssociationFields: $addedToOneAssociationFields,
            sinceVersion: $entity->sinceVersion,
            removedInVersion: $entity->removedInVersion,
            hiddenInDeployments: $entity->hiddenInDeployments,
            hiddenFieldsByDeployment: $entity->hiddenFieldsByDeployment,
            featureFlag: $entity->featureFlag,
        );
    }

    /**
     * @param array<string, true> $visibleTypeNames
     */
    private function demoteFkTargetIfHidden(FieldBlueprint $field, array $visibleTypeNames): FieldBlueprint
    {
        if ($field->fkTargetTypeName === null) {
            return $field;
        }
        if (isset($visibleTypeNames[$field->fkTargetTypeName])) {
            return $field;
        }

        return new FieldBlueprint(
            graphqlName: $field->graphqlName,
            dalPropertyName: $field->dalPropertyName,
            kind: $field->kind,
            nonNull: $field->nonNull,
            filterable: $field->filterable,
            deprecationReason: $field->deprecationReason,
            enumClass: $field->enumClass,
            fkTargetTypeName: null,
            sinceVersion: $field->sinceVersion,
            removedInVersion: $field->removedInVersion,
            dalFilterPropertyName: $field->dalFilterPropertyName,
        );
    }

    private function isVisible(?GraphQlApiVersion $since, ?GraphQlApiVersion $removed, GraphQlApiVersion $version): bool
    {
        return GraphQlApiVersionWindow::contains($version, $since, $removed);
    }
}
