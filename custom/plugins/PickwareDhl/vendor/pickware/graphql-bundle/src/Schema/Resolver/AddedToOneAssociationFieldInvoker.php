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

use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Exposure\AddedToOneAssociationFieldResolver;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class AddedToOneAssociationFieldInvoker
{
    public function __construct(
        private AddedToOneAssociationFieldResolver $resolver,
    ) {}

    /**
     * @param array<string, mixed> $arguments
     */
    public function __invoke(mixed $rootValue, array $arguments, mixed $context): ?Entity
    {
        if (!$rootValue instanceof Entity) {
            return null;
        }

        return $this->resolver->resolve($rootValue, ContextResolver::shopwareContextFrom($context));
    }
}
