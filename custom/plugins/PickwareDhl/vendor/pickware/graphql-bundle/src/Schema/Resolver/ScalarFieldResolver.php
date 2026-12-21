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
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Default per-field resolver for an auto-generated scalar field.
 *
 * Reads the value from the parent {@see Entity} via its DAL property
 * name. Replaces the inline
 * `static fn(Entity $entity): mixed => $entity->get($propertyName)`
 * previously emitted from
 * {@see EntityTypeBuilder::buildFromBlueprint()}.
 */
#[Exclude]
final readonly class ScalarFieldResolver
{
    public function __construct(
        private string $propertyName,
    ) {}

    public function __invoke(Entity $entity): mixed
    {
        return $entity->get($this->propertyName);
    }
}
