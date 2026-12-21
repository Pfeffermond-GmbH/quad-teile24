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

use Pickware\GraphqlBundle\Schema\GraphQLTypeNameResolver;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ParentAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Throwable;

/**
 * Compiles a DAL {@see AssociationField} into an {@see AssociationBlueprint}.
 * Encapsulates cardinality detection, FK property resolution, and the M2M
 * inverse-path discovery the runtime nested keyset resolver needs.
 */
final class AssociationCompiler
{
    public function __construct(
        private readonly GraphQLTypeNameResolver $typeNameResolver,
    ) {}

    /**
     * @param EntityDefinition<Entity> $parentDefinition
     */
    public function compile(AssociationField $field, EntityDefinition $parentDefinition): ?AssociationBlueprint
    {
        $targetEntityName = $this->targetEntityName($field);
        if ($targetEntityName === null) {
            return null;
        }

        $cardinality = match (true) {
            $field instanceof OneToManyAssociationField => AssociationCardinality::OneToMany,
            $field instanceof ManyToManyAssociationField => AssociationCardinality::ManyToMany,
            $field instanceof ManyToOneAssociationField => AssociationCardinality::ManyToOne,
            $field instanceof OneToOneAssociationField => AssociationCardinality::OneToOne,
            default => null,
        };

        if ($cardinality === null) {
            return null;
        }

        $toMany = $cardinality->isToMany();

        $referenceField = null;
        $localField = 'id';
        $reverseMappingProperty = null;
        $mappingLocalProperty = null;
        $mappingVersionProperty = null;
        if ($field instanceof OneToManyAssociationField) {
            // FK on the *child* entity that points back at the parent.
            // Shopware's OneToManyAssociationField stores the snake_case
            // storage column (e.g. `order_id`), but the nested keyset
            // resolver uses these to build DAL `EqualsFilter`s and to
            // read `Entity::get()`, both of which work on the camelCase
            // property name (`orderId`). Resolve storage → property here
            // so the runtime resolver never has to re-walk the DAL.
            $referenceField = $this->resolveFkPropertyName(
                $field->getReferenceDefinition(),
                $field->getReferenceField(),
            ) ?? $field->getReferenceField();
            $localField = $this->resolveFkPropertyName(
                $parentDefinition,
                $field->getLocalField(),
            ) ?? $field->getLocalField();
        } elseif ($field instanceof ManyToManyAssociationField) {
            // M2M has no direct FK on the target. The resolver instead
            // routes the parent-bound filter through a DAL path on the
            // target that walks back to the parent. Two shapes work
            // and we try them in order so we cover both Shopware-core
            // M2Ms (which declare the relationship symmetrically as
            // M2M on both sides, e.g. `Tag.orders`) and custom Pickware
            // mappings (which sometimes only expose the inverse as an
            // explicit `OneToMany` onto the mapping definition):
            //
            //  1. inverse ManyToMany on the target whose mapping
            //     definition matches → path `<inverseM2M>.<parentPk>`
            //     (e.g. `orders.id` on Tag for `Order.tags`).
            //  2. inverse OneToMany on the target pointing at the
            //     mapping definition → path `<inverseOneToMany>.<fkOnMapping>`
            //     (e.g. `orderTags.orderId` on Tag, if Tag declared it).
            //
            // Both produce the same SQL: an `INNER JOIN` against the
            // mapping table filtered by the parent id, preserving keyset
            // pagination on the target's primary key.
            $mappingDefinition = $field->getMappingDefinition();
            $targetDefinition = $field->getToManyReferenceDefinition();
            $localField = $this->resolveFkPropertyName(
                $parentDefinition,
                $field->getLocalField(),
            ) ?? $field->getLocalField();

            $inverseM2M = $this->findInverseManyToManyProperty($targetDefinition, $mappingDefinition);
            if ($inverseM2M !== null) {
                $reverseMappingProperty = $inverseM2M;
                // Filter against the parent's PK property on the *parent*
                // entity, which `Entity::get($localField)` reads when the
                // runtime resolver constructs the EqualsFilter value.
                $mappingLocalProperty = $localField;
                if ($parentDefinition->isVersionAware()) {
                    $mappingVersionProperty = 'versionId';
                }
            } else {
                $reverseMappingProperty = $this->findInverseOneToManyProperty(
                    $targetDefinition,
                    $mappingDefinition,
                );
                $mappingLocalProperty = $this->resolveFkPropertyName(
                    $mappingDefinition,
                    $field->getMappingLocalColumn(),
                );
                if ($parentDefinition->isVersionAware()) {
                    $mappingVersionProperty = $this->findReferenceVersionProperty($mappingDefinition, $parentDefinition);
                }
            }
        }

        $propertyName = $field->getPropertyName();

        return new AssociationBlueprint(
            graphqlName: $this->typeNameResolver->fieldName($propertyName),
            dalPropertyName: $propertyName,
            targetEntityName: $targetEntityName,
            toMany: $toMany,
            cardinality: $cardinality,
            referenceField: $referenceField,
            localField: $localField,
            isParent: $field instanceof ParentAssociationField,
            reverseMappingProperty: $reverseMappingProperty,
            mappingLocalProperty: $mappingLocalProperty,
            mappingVersionProperty: $mappingVersionProperty,
        );
    }

    /**
     * Applies public GraphQL field renames keyed by DAL property name. The
     * renamed association keeps its DAL binding; only the schema-visible
     * field name changes.
     *
     * @param list<AssociationBlueprint> $associations
     * @param array<string, string> $renames
     *
     * @return list<AssociationBlueprint>
     */
    public function applyRenames(array $associations, array $renames): array
    {
        $result = [];
        foreach ($associations as $association) {
            $graphqlName = $renames[$association->dalPropertyName] ?? null;
            $result[] = $graphqlName === null ? $association : new AssociationBlueprint(
                graphqlName: $graphqlName,
                dalPropertyName: $association->dalPropertyName,
                targetEntityName: $association->targetEntityName,
                toMany: $association->toMany,
                cardinality: $association->cardinality,
                referenceField: $association->referenceField,
                localField: $association->localField,
                isParent: $association->isParent,
                reverseMappingProperty: $association->reverseMappingProperty,
                mappingLocalProperty: $association->mappingLocalProperty,
                mappingVersionProperty: $association->mappingVersionProperty,
            );
        }

        return $result;
    }

    /**
     * Find the ManyToMany association on $targetDefinition that
     * declares the same mapping definition as the source M2M (e.g.
     * `orders` on `TagDefinition` for the `Order.tags` field, both
     * going through `OrderTagDefinition`). This is the standard
     * Shopware-core M2M shape, where both sides declare the
     * relationship symmetrically. Returns `null` when the target does
     * not declare the inverse M2M.
     *
     * @param EntityDefinition<Entity> $targetDefinition
     * @param EntityDefinition<Entity> $mappingDefinition
     */
    private function findInverseManyToManyProperty(
        EntityDefinition $targetDefinition,
        EntityDefinition $mappingDefinition,
    ): ?string {
        foreach ($targetDefinition->getFields() as $field) {
            if (!$field instanceof ManyToManyAssociationField) {
                continue;
            }
            try {
                $candidateMapping = $field->getMappingDefinition();
            } catch (Throwable) {
                continue;
            }
            if ($candidateMapping::class === $mappingDefinition::class) {
                return $field->getPropertyName();
            }
        }

        return null;
    }

    /**
     * Find the OneToMany association on $targetDefinition that points
     * back at the M2M mapping definition (e.g. `orderTags` on
     * `TagDefinition` for the `order_tag` mapping). Returns `null` when
     * the target does not declare the inverse — used as a fallback for
     * M2M mappings where only the OneToMany side is declared on the
     * target.
     *
     * @param EntityDefinition<Entity> $targetDefinition
     * @param EntityDefinition<Entity> $mappingDefinition
     */
    private function findInverseOneToManyProperty(
        EntityDefinition $targetDefinition,
        EntityDefinition $mappingDefinition,
    ): ?string {
        foreach ($targetDefinition->getFields() as $field) {
            if (!$field instanceof OneToManyAssociationField) {
                continue;
            }
            try {
                $referenceDefinition = $field->getReferenceDefinition();
            } catch (Throwable) {
                continue;
            }
            if ($referenceDefinition::class === $mappingDefinition::class) {
                return $field->getPropertyName();
            }
        }

        return null;
    }

    /**
     * @param EntityDefinition<Entity> $mappingDefinition
     * @param EntityDefinition<Entity> $parentDefinition
     */
    private function findReferenceVersionProperty(
        EntityDefinition $mappingDefinition,
        EntityDefinition $parentDefinition,
    ): ?string {
        $firstParentVersionProperty = null;
        foreach ($mappingDefinition->getFields() as $field) {
            if (!$field instanceof ReferenceVersionField || $field->getVersionReferenceClass() !== $parentDefinition::class) {
                continue;
            }
            // Shopware's own mapping joins expect this storage name, and it stays unambiguous when a mapping references
            // the parent entity twice.
            if ($field->getStorageName() === $parentDefinition->getEntityName() . '_version_id') {
                return $field->getPropertyName();
            }
            $firstParentVersionProperty ??= $field->getPropertyName();
        }

        return $firstParentVersionProperty;
    }

    private function targetEntityName(AssociationField $field): ?string
    {
        try {
            if ($field instanceof ManyToManyAssociationField) {
                return $field->getToManyReferenceDefinition()->getEntityName();
            }

            return $field->getReferenceDefinition()->getEntityName();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Translates a DAL storage column name (snake_case, e.g. `order_id`)
     * to the corresponding property name (camelCase, e.g. `orderId`) on
     * the supplied definition by scanning its FK / Id fields. Returns
     * `null` when no field carries that storage name — the caller falls
     * back to the original value so non-FK references (the default
     * `'id'`, custom raw column names) stay untouched.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function resolveFkPropertyName(EntityDefinition $definition, string $storageName): ?string
    {
        foreach ($definition->getFields() as $field) {
            if (!$field instanceof FkField && !$field instanceof IdField) {
                continue;
            }
            if ($field->getStorageName() === $storageName) {
                return $field->getPropertyName();
            }
        }

        return null;
    }
}
