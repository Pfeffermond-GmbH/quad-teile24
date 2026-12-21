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

use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Resolver for the auto-generated `id: ID!` field on every Pickware
 * GraphQL entity type. Encodes the parent entity's UUID as an opaque,
 * URL-safe Relay global ID under the bound type name.
 *
 * Replaces the inline closure
 * previously emitted from
 * {@see EntityTypeBuilder::buildFromBlueprint()}.
 */
#[Exclude]
final readonly class GlobalIdResolver
{
    public function __construct(
        private string $typeName,
    ) {}

    public function __invoke(Entity $entity): string
    {
        return GlobalId::encode($this->typeName, $entity->getUniqueIdentifier());
    }
}
