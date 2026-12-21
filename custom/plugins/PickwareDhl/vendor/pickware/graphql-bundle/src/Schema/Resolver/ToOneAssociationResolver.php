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

use Pickware\GraphqlBundle\Schema\AssociationFieldMapper;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for an auto-generated to-one association.
 *
 * Replaces the inline
 * `static function(Entity $entity) use ($propertyName)` previously emitted
 * from {@see AssociationFieldMapper::toOneFieldDefinition()}.
 * Each instance binds the DAL property name on a `final readonly` property
 * so stack traces / profilers identify the resolver by class and the
 * behaviour can be unit-tested without closure introspection.
 */
#[Exclude]
final readonly class ToOneAssociationResolver
{
    public function __construct(
        private string $propertyName,
    ) {}

    public function __invoke(Entity $entity): ?Entity
    {
        $value = $entity->get($this->propertyName);

        return $value instanceof Entity ? $value : null;
    }
}
