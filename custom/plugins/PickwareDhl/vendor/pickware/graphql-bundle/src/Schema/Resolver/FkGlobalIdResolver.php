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

use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for foreign-key scalar fields whose referenced
 * entity is exposed in the same GraphQL schema. Reads the raw UUID
 * from the parent {@see Entity} and encodes it as a Relay
 * {@see GlobalId} using the target type name so the value can be
 * passed straight back into `node(id: ID!)` for a typed refetch.
 *
 * Wired in by {@see EntityTypeBuilder::buildFromBlueprint()} whenever a
 * {@see FieldBlueprint} carries a
 * non-null `fkTargetTypeName`.
 */
#[Exclude]
final readonly class FkGlobalIdResolver
{
    public function __construct(
        private string $propertyName,
        private string $targetTypeName,
    ) {}

    public function __invoke(Entity $entity): ?string
    {
        $rawId = $entity->get($this->propertyName);
        if ($rawId === null) {
            return null;
        }

        return GlobalId::encode($this->targetTypeName, (string) $rawId);
    }
}
