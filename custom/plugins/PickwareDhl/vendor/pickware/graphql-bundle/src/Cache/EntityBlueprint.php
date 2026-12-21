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

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Pickware\GraphqlBundle\FeatureFlag\GatingFeatureFlag;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Precomputed snapshot of one {@see EntityExposure}, holding everything
 * the runtime applier needs to build a frozen `MutableObjectType` plus
 * its Relay Connection wrapper without touching the DAL.
 *
 * Read authorization runs only through the GraphQL access-scope system
 * (`readAccessScopes`); Shopware does not check read privileges for reads
 * made from PHP code.
 *
 * `defaultSort` mirrors {@see EntityExposure::defaultSort()} so list
 * resolvers can apply a deterministic server-side ordering. The
 * client-controlled `sort` argument was removed .
 */
#[Exclude]
final class EntityBlueprint
{
    // Precomputed plural name for the root list field
    // (e.g. `products`). Defaults to `lcfirst(typeName) . 's'` when
    // the exposure does not override {@see EntityExposure::listName()};
    // overrides cover the cases where naive English pluralization is
    // wrong (`Currency` → `currencies`, `Category` → `categories`).
    public readonly string $listFieldName;

    /**
     * @param GraphQlApiVersion|null $sinceVersion GraphQL API version in which this entity's type
     *        first appears. Null means "always present" — the lowest-overhead default. Stored
     *        as an enum case directly; enums round-trip through `var_export()` in PHP 8.1+,
     *        so the {@see SchemaBlueprint} stays cacheable.
     * @param GraphQlApiVersion|null $removedInVersion GraphQL API version in which the entity's
     *        type is removed. Null means "never removed".
     */
    public function __construct(
        public readonly string $exposureClass,
        /** @var class-string<EntityDefinition<Entity>> */
        public readonly string $definitionClass,
        public readonly string $entityName,
        public readonly string $typeName,
        /** @var list<FieldBlueprint> */
        public readonly array $scalarFields,
        /** @var list<AssociationBlueprint> */
        public readonly array $associationFields,
        /** @var list<string> */
        public readonly array $eagerLoadAssociations,
        /** @var list<array{field: string, direction: 'ASC'|'DESC'}> */
        public readonly array $defaultSort = [],
        /** @var list<class-string<GraphQLAccessScope>> */
        public readonly array $readAccessScopes = [],
        public readonly ?KeysetSpec $keysetSort = null,
        string $listFieldName = '',
        /**
         * Runtime-resolution specs for fields contributed by
         * {@see InlinedAssociationExposureExtension}s. Each spec carries
         * its own synthetic GraphQL field name; the matching SDL shape
         * lives in {@see $scalarFields}.
         *
         * @var list<InlinedAssociationFieldSpec>
         */
        public readonly array $inlinedAssociationFields = [],
        /**
         * Schema-shape specs for to-many connection fields contributed via
         * {@see EntityExposure::addedConnectionFields()} /
         * {@see EntityExposureExtension::addedConnectionFields()}.
         * The matching runtime resolvers are looked up by the schema builder.
         *
         * @var list<AddedConnectionFieldSpec>
         */
        public readonly array $addedConnectionFields = [],
        /** @var list<AddedToOneAssociationFieldSpec> */
        public readonly array $addedToOneAssociationFields = [],
        public readonly ?GraphQlApiVersion $sinceVersion = null,
        public readonly ?GraphQlApiVersion $removedInVersion = null,
        /** @var list<GraphQlDeployment> */
        public readonly array $hiddenInDeployments = [],
        /**
         * GraphQL names of the fields this type does not have in a deployment, keyed by the deployment's value.
         *
         * @var array<string, list<string>>
         */
        public readonly array $hiddenFieldsByDeployment = [],
        public readonly ?GatingFeatureFlag $featureFlag = null,
    ) {
        $this->listFieldName = $listFieldName !== '' ? $listFieldName : lcfirst($typeName) . 's';
    }

    /**
     * @param array{
     *     exposureClass: string,
     *     definitionClass: class-string<EntityDefinition<Entity>>,
     *     entityName: string,
     *     typeName: string,
     *     scalarFields: list<FieldBlueprint>,
     *     associationFields: list<AssociationBlueprint>,
     *     eagerLoadAssociations: list<string>,
     *     defaultSort?: list<array{field: string, direction: 'ASC'|'DESC'}>,
     *     readAccessScopes?: list<class-string<GraphQLAccessScope>>,
     *     keysetSort?: KeysetSpec|null,
     *     listFieldName?: string,
     *     inlinedAssociationFields?: list<InlinedAssociationFieldSpec>,
     *     addedConnectionFields?: list<AddedConnectionFieldSpec>,
     *     addedToOneAssociationFields?: list<AddedToOneAssociationFieldSpec>,
     *     sinceVersion?: GraphQlApiVersion|null,
     *     removedInVersion?: GraphQlApiVersion|null,
     *     hiddenInDeployments?: list<GraphQlDeployment>,
     *     hiddenFieldsByDeployment?: array<string, list<string>>,
     *     featureFlag?: GatingFeatureFlag|null,
     * } $state
     */
    public static function __set_state(array $state): self
    {
        return new self(
            exposureClass: $state['exposureClass'],
            definitionClass: $state['definitionClass'],
            entityName: $state['entityName'],
            typeName: $state['typeName'],
            scalarFields: $state['scalarFields'],
            associationFields: $state['associationFields'],
            eagerLoadAssociations: $state['eagerLoadAssociations'],
            defaultSort: $state['defaultSort'] ?? [],
            readAccessScopes: $state['readAccessScopes'] ?? [],
            keysetSort: $state['keysetSort'] ?? null,
            listFieldName: $state['listFieldName'] ?? '',
            inlinedAssociationFields: $state['inlinedAssociationFields'] ?? [],
            addedConnectionFields: $state['addedConnectionFields'] ?? [],
            addedToOneAssociationFields: $state['addedToOneAssociationFields'] ?? [],
            sinceVersion: $state['sinceVersion'] ?? null,
            removedInVersion: $state['removedInVersion'] ?? null,
            hiddenInDeployments: $state['hiddenInDeployments'] ?? [],
            hiddenFieldsByDeployment: $state['hiddenFieldsByDeployment'] ?? [],
            featureFlag: $state['featureFlag'] ?? null,
        );
    }
}
