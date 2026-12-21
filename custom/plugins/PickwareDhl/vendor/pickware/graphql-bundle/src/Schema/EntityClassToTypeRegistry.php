<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Lookup table from a DAL {@see Entity} FQCN to its registered GraphQL
 * {@see MutableObjectType}.
 *
 * Used by the mutation infrastructure to map a controller
 * method's declared return type back to the schema's matching object
 * type. Populated by {@see SchemaBuilder} during the per-entity build
 * loop so the registry is fresh on every schema build (warm or cold)
 * and never stale across rebuilds.
 */
final class EntityClassToTypeRegistry
{
    /** @var array<class-string<Entity>, MutableObjectType> */
    private array $byClass = [];

    /**
     * @param class-string<Entity> $entityClass
     */
    public function register(string $entityClass, MutableObjectType $type): void
    {
        $this->byClass[$entityClass] = $type;
    }

    /**
     * @param class-string<Entity> $entityClass
     */
    public function find(string $entityClass): ?MutableObjectType
    {
        return $this->byClass[$entityClass] ?? null;
    }

    public function reset(): void
    {
        $this->byClass = [];
    }
}
