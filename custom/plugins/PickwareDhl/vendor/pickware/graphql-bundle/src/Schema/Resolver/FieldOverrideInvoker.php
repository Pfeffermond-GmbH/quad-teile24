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
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Adapts a {@see FieldResolver} (per-field override) to
 * the webonyx `resolveFn` signature by unwrapping the request-scoped
 * GraphQL execution context to a plain Shopware {@see Context}.
 *
 * closure-to-class refactor: replaces the inline closure
 * previously emitted from
 * {@see EntityTypeBuilder::buildFromBlueprint()}.
 */
#[Exclude]
final readonly class FieldOverrideInvoker
{
    public function __construct(
        private FieldResolver $override,
    ) {}

    /**
     * @param array<string, mixed> $arguments
     */
    public function __invoke(Entity $entity, array $arguments, mixed $context): mixed
    {
        return $this->override->resolve($entity, $arguments, ContextResolver::shopwareContextFrom($context));
    }
}
