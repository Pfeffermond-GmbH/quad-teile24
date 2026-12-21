<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Resolver;

use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Cache\AssociationBlueprint;
use Pickware\GraphqlBundle\Cache\AssociationCardinality;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Filter\FilterInputToCriteriaTranslator;
use Pickware\GraphqlBundle\Pagination\ConnectionResult;
use Pickware\GraphqlBundle\Pagination\KeysetConnectionExecutor;
use Pickware\GraphqlBundle\Pagination\PageInfo;
use Pickware\GraphqlBundle\Schema\ResolveInfoToCriteria;
use RuntimeException;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\AndFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for an auto-generated nested to-many connection
 * ("do not fake nested connections from already-loaded
 * collections").
 *
 * For an `OneToMany` association the resolver issues an independent
 * keyset query against the *target* entity restricted by the parent's
 * id, instead of paginating an already-hydrated `EntityCollection`
 * client-side. This keeps:
 *
 *  - server-side keyset semantics consistent across root and nested
 *    connections,
 *  - cost predictable: each nested page only loads `first + 1` rows,
 *  - filters available on nested connections via the same
 *    {@see FilterInputToCriteriaTranslator},
 *  - nested associations selected under the connection auto-loaded via
 *    {@see ResolveInfoToCriteria}, so a query like
 *    `orders { lineItems { product { … } } }` hydrates `product` in the
 *    same DAL round-trip without requiring an explicit
 *    `eagerLoadAssociations()` declaration.
 *
 * For `ManyToMany` associations the resolver applies the same keyset
 * pattern but routes the parent-bound filter through the mapping
 * definition's inverse OneToMany on the target (e.g. for `Order.tags`
 * it filters `Tag` by `orderTags.orderId = parent.id`). DAL turns this
 * into the expected `INNER JOIN order_tag`, so pagination, GraphQL
 * filters, and {@see ResolveInfoToCriteria}-driven nested hydration
 * compose exactly like in the OneToMany path.
 *
 * If the target entity is unexposed, or — for M2M — the mapping
 * definition's inverse OneToMany is not declared on the target, the
 * resolver returns an empty connection so the schema remains queryable
 * even though no rows are returned.
 */
#[Exclude]
final readonly class NestedConnectionResolver
{
    public function __construct(
        private KeysetConnectionExecutor $keysetConnectionExecutor,
        private FilterInputToCriteriaTranslator $filterTranslator,
        private EntityBlueprintRegistry $entityBlueprintRegistry,
        private DefinitionInstanceRegistry $definitionInstanceRegistry,
        private ResolveInfoToCriteria $resolveInfoToCriteria,
        private AssociationBlueprint $association,
    ) {}

    /**
     * @param array{first?: int|null, after?: string|null, filter?: array<string, mixed>|null} $arguments
     *
     * @return ConnectionResult<Entity>
     */
    public function __invoke(
        mixed $rootValue,
        array $arguments,
        mixed $context,
        ResolveInfo $resolveInfo,
    ): ConnectionResult {
        if (!$rootValue instanceof Entity) {
            return ConnectionResult::empty();
        }

        $targetBlueprint = $this->entityBlueprintRegistry->forEntityName($this->association->targetEntityName);
        if ($targetBlueprint === null) {
            // Unexposed target — skip gracefully so the schema remains
            // queryable even though no rows are returned.
            return new ConnectionResult([], PageInfo::empty());
        }

        $parentFilterField = $this->resolveParentFilterField();
        if ($parentFilterField === null) {
            // OneToMany without a resolved reference field, or a
            // ManyToMany whose target does not declare an inverse
            // OneToMany to the mapping definition. Either way we cannot
            // build a parent-bound DAL filter, so degrade gracefully
            // instead of leaking an unfiltered list.
            return new ConnectionResult([], PageInfo::empty());
        }

        $shopwareContext = ContextResolver::shopwareContextFrom($context);

        $parentLocalValue = $rootValue->get($this->association->localField);
        if ($parentLocalValue === null) {
            return new ConnectionResult([], PageInfo::empty());
        }

        if (!is_scalar($parentLocalValue)) {
            throw new RuntimeException(sprintf(
                'Parent local field "%s" must hydrate to a scalar primary-key value to drive a nested keyset query, got %s.',
                $this->association->localField,
                get_debug_type($parentLocalValue),
            ));
        }

        $criteria = new Criteria();
        $criteria->addFilter($this->createParentFilter($parentFilterField, $parentLocalValue, $rootValue));

        foreach ($targetBlueprint->eagerLoadAssociations as $association) {
            $criteria->addAssociation($association);
        }
        $targetDefinition = $this->definitionInstanceRegistry->get($targetBlueprint->definitionClass);
        $this->resolveInfoToCriteria->applyTo($criteria, $resolveInfo, $targetDefinition);

        if (isset($arguments['filter']) && is_array($arguments['filter'])) {
            /** @var array<string, mixed> $filterInput */
            $filterInput = $arguments['filter'];
            $this->filterTranslator->applyTo($criteria, $targetBlueprint, $filterInput);
        }

        return $this->keysetConnectionExecutor->execute(
            $targetBlueprint,
            $criteria,
            $shopwareContext,
            $arguments,
        );
    }

    private function createParentFilter(string $parentFilterField, string|int|float|bool $parentLocalValue, Entity $rootValue): Filter
    {
        $parentFilter = new EqualsFilter($parentFilterField, $parentLocalValue);
        if (
            $this->association->cardinality !== AssociationCardinality::ManyToMany
            || $this->association->mappingVersionProperty === null
        ) {
            return $parentFilter;
        }

        // Both conditions must hold for the same mapping row, which the DAL only guarantees within one multi filter.
        return new AndFilter([
            $parentFilter,
            new EqualsFilter(
                $this->association->reverseMappingProperty . '.' . $this->association->mappingVersionProperty,
                $rootValue->get('versionId'),
            ),
        ]);
    }

    /**
     * The DAL field path used to bind the keyset query on the target
     * entity to a single parent. For OneToMany this is the FK on the
     * child (e.g. `orderId` on `OrderLineItem`). For ManyToMany this
     * is the dotted path the compiler resolved through the target's
     * inverse association — either an inverse M2M (e.g. `orders.id` on
     * `Tag` for `Order.tags`) or an inverse OneToMany onto the mapping
     * definition (e.g. `orderTags.orderId`). Either path translates
     * into an `INNER JOIN` against the mapping table at runtime,
     * preserving keyset pagination on the target's primary key.
     * Returns `null` when neither shape is available; the caller
     * degrades to an empty connection.
     */
    private function resolveParentFilterField(): ?string
    {
        if ($this->association->cardinality === AssociationCardinality::ManyToMany) {
            if (
                $this->association->reverseMappingProperty === null
                || $this->association->mappingLocalProperty === null
            ) {
                return null;
            }

            return $this->association->reverseMappingProperty
                . '.' . $this->association->mappingLocalProperty;
        }

        return $this->association->referenceField;
    }
}
