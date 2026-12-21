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
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ParentAssociationField;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for Shopware's self-referencing parent association
 * ({@see ParentAssociationField},
 * e.g. `Product.parent`, `Category.parent`, `Media.parent`).
 *
 * Shopware-core blocks `Criteria::addAssociation('parent')` (it throws
 * `ParentAssociationCanNotBeFetched`) to prevent recursive joins on
 * heavily-nested tree entities, so the standard
 * {@see ToOneAssociationResolver} (which simply reads the hydrated
 * association) cannot work for `parent`. Instead this resolver issues a
 * dedicated repository fetch keyed by the row's `parentId` foreign key,
 * mirroring the same path Shopware itself uses internally to walk parent
 * chains.
 *
 * Nested associations underneath `parent` are honoured: the resolver
 * threads its `ResolveInfo` into the shared
 * {@see EntityQueryExecutor::fetchOneByPrimaryKey()} so selections like
 * `product { parent { manufacturer { name } } }` produce exactly one
 * extra DAL query with the right joins, not N. Going through the shared
 * executor also guarantees the target exposure's blueprint eager-load
 * defaults (synthetic state-machine fields etc.) hydrate the same way
 * they do on the regular `<entity>(id:)` query path.
 */
#[Exclude]
final readonly class ParentAssociationResolver
{
    /**
     * ParentFkField is always declared with this property name by Shopware
     * core, so the resolver can safely read it from any Entity that carries
     * a self-referencing parent association.
     */
    private const PARENT_ID_PROPERTY = 'parentId';

    public function __construct(
        private EntityQueryExecutor $entityQueryExecutor,
        private EntityBlueprintRegistry $entityBlueprintRegistry,
        private DefinitionInstanceRegistry $definitionInstanceRegistry,
        private AssociationBlueprint $association,
    ) {}

    /**
     * @param array<string, mixed> $arguments
     */
    public function __invoke(
        mixed $rootValue,
        array $arguments,
        mixed $context,
        ResolveInfo $resolveInfo,
    ): ?Entity {
        if (!$rootValue instanceof Entity) {
            return null;
        }

        // Reading the parent foreign key through `Entity::get()` returns
        // `null` for root rows (those with no parent) and we short-circuit
        // so the resolver does not waste a DAL query just to confirm the
        // absence.
        $parentId = $rootValue->get(self::PARENT_ID_PROPERTY);
        if (!is_string($parentId) || $parentId === '') {
            return null;
        }

        $targetBlueprint = $this->entityBlueprintRegistry->forEntityName($this->association->targetEntityName);
        if ($targetBlueprint === null) {
            return null;
        }
        $targetDefinition = $this->definitionInstanceRegistry->get($targetBlueprint->definitionClass);

        return $this->entityQueryExecutor->fetchOneByPrimaryKey(
            $targetBlueprint,
            $targetDefinition,
            $parentId,
            $resolveInfo,
            ContextResolver::shopwareContextFrom($context),
        );
    }
}
