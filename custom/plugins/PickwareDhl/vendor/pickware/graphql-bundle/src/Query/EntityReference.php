<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use Attribute;
use Pickware\GraphqlBundle\Mutation\Input\ArrayOf;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Turns a property of a {@see GraphQLOutputObject} that holds DAL ids into a field of the exposed entity type, so a
 * computed result references the nodes of the graph instead of copying their fields:
 *
 * ```php
 * #[EntityReference(ProductDefinition::class)]
 * public ?string $product, // `product: Product`
 *
 * #[ArrayOf('string')]
 * #[EntityReference(WarehouseDefinition::class)]
 * public array $warehouses, // `warehouses: [Warehouse!]`
 * ```
 *
 * The client selects the entity's fields like anywhere else in the graph. The references of one field are loaded
 * together, with one query for all rows. The field is gated by the read scopes and the feature flag of the entity's
 * exposure, and its row-level read filters apply: a single reference to a row the caller may not read resolves to
 * `null`, and a list leaves the row out. Both kinds of field are nullable, so that a caller without the entity's read
 * scopes gets `null` for the field instead of losing the whole result. A list of references needs {@see ArrayOf} with
 * `'string'`.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class EntityReference
{
    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     */
    public function __construct(public string $definitionClass) {}
}
