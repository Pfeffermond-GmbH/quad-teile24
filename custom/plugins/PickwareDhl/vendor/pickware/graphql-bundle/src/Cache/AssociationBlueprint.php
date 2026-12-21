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

use Pickware\GraphqlBundle\Schema\NodeInterfaceProvider;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ParentAssociationField;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Precomputed metadata for a single GraphQL association field. Captures
 * the DAL property name (used by {@see Entity::get()}),
 * the resolved target entity name (so the applier can ask
 * {@see NodeInterfaceProvider::typeForEntityName()}
 * without re-running DAL reference resolution), and the cardinality
 * (`toMany` controls whether the runtime field is wrapped in a Relay
 * Connection vs returned as a single nullable object).
 *
 * For `OneToMany` to-many associations the blueprint additionally
 * captures the `referenceField` — the DAL property name on the *child*
 * entity that points back at the parent. The runtime nested-connection
 * resolver needs this so it can build the parent-bound base filter
 * (`EqualsFilter(referenceField, parent.id)`) for the server-side keyset
 * query ("do not fake nested connections from already-loaded
 * collections").
 *
 * `localField` mirrors {@see OneToManyAssociationField::getLocalField()},
 * defaulting to `'id'`. It tells the resolver which property of the
 * *parent* entity carries the value the child's `referenceField` is
 * compared against.
 *
 * For {@see ManyToManyAssociationField} associations `referenceField`
 * stays `null` because there is no direct FK on the target entity.
 * Instead the blueprint captures a dotted path on the target that
 * walks back to the parent so the runtime resolver can build a single
 * DAL `EqualsFilter` — DAL translates either shape into the expected
 * `INNER JOIN` against the mapping table while preserving keyset
 * pagination on the target's primary key. The compiler picks one of
 * two shapes per M2M:
 *
 *  - inverse M2M (Shopware-core default): `reverseMappingProperty`
 *    is the symmetric M2M property on the target (e.g. `orders` on
 *    `TagDefinition` for `Order.tags`) and `mappingLocalProperty` is
 *    the parent's PK property (e.g. `id`), producing the path
 *    `orders.id = parent.id`.
 *  - inverse OneToMany fallback: `reverseMappingProperty` is the
 *    OneToMany on the target pointing at the mapping definition
 *    (e.g. `orderTags` if `TagDefinition` declared it) and
 *    `mappingLocalProperty` is the FK property on the mapping
 *    pointing at the parent (e.g. `orderId` on `OrderTagDefinition`),
 *    producing the path `orderTags.orderId = parent.id`.
 *
 * Both fields are `null` when neither inverse is declared on the
 * target; the runtime resolver then degrades to an empty connection.
 *
 * When the parent is version-aware, `mappingVersionProperty` is the
 * property on the same path that holds the parent's version (e.g.
 * `versionId` for `orders`, `orderVersionId` for `orderTags`). The
 * mapping table holds rows for every version of the parent, so without
 * it a draft version's mapping rows leak into the live parent's
 * connection.
 */
#[Exclude]
final class AssociationBlueprint
{
    /**
     * @param bool $isParent True for Shopware's self-referencing
     *        {@see ParentAssociationField}.
     *        Shopware-core's DAL throws `ParentAssociationCanNotBeFetched` when this
     *        association is added to a `Criteria`, so the runtime mapper routes it through
     *        a dedicated resolver that re-fetches the parent by `parentId` instead.
     */
    public function __construct(
        public readonly string $graphqlName,
        public readonly string $dalPropertyName,
        public readonly string $targetEntityName,
        public readonly bool $toMany,
        public readonly AssociationCardinality $cardinality,
        public readonly ?string $referenceField,
        public readonly string $localField,
        public readonly bool $isParent = false,
        public readonly ?string $reverseMappingProperty = null,
        public readonly ?string $mappingLocalProperty = null,
        public readonly ?string $mappingVersionProperty = null,
    ) {}

    /**
     * @param array{
     *     graphqlName: string,
     *     dalPropertyName: string,
     *     targetEntityName: string,
     *     toMany: bool,
     *     cardinality: AssociationCardinality,
     *     referenceField: string|null,
     *     localField: string,
     *     isParent?: bool,
     *     reverseMappingProperty?: string|null,
     *     mappingLocalProperty?: string|null,
     *     mappingVersionProperty?: string|null,
     * } $state
     */
    public static function __set_state(array $state): self
    {
        return new self(
            graphqlName: $state['graphqlName'],
            dalPropertyName: $state['dalPropertyName'],
            targetEntityName: $state['targetEntityName'],
            toMany: $state['toMany'],
            cardinality: $state['cardinality'],
            referenceField: $state['referenceField'],
            localField: $state['localField'],
            isParent: $state['isParent'] ?? false,
            reverseMappingProperty: $state['reverseMappingProperty'] ?? null,
            mappingLocalProperty: $state['mappingLocalProperty'] ?? null,
            mappingVersionProperty: $state['mappingVersionProperty'] ?? null,
        );
    }
}
