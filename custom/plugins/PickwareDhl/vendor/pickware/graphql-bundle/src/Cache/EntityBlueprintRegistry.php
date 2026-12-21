<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * In-process registry mapping DAL entity names (e.g. `product`) and the
 * matching DAL entity classes (e.g. `ProductEntity::class`) to the
 * compiled {@see EntityBlueprint} for the exposure that owns them.
 *
 * Populated by the {@see SchemaBuilder}
 * while it iterates exposures, so the nested-connection resolver, the
 * single-entity executor, and the mutation result loader can look up
 * the target entity's keyset spec, ACL right, type name, eager-load
 * defaults etc. at runtime without re-walking the schema blueprint.
 *
 * Returns `null` for unregistered lookups — callers treat
 * "no blueprint" the same way they treat "no exposure": skip / fall
 * back to the unmodified input so the schema remains queryable even
 * though no extra data is loaded.
 */
final class EntityBlueprintRegistry
{
    /**
     * @var array<string, EntityBlueprint> keyed by `entityName`
     */
    private array $byEntityName = [];

    /**
     * @var array<class-string<Entity>, EntityBlueprint>
     */
    private array $byEntityClass = [];

    /**
     * @param class-string<Entity> $entityClass
     */
    public function register(EntityBlueprint $blueprint, string $entityClass): void
    {
        $this->byEntityName[$blueprint->entityName] = $blueprint;
        $this->byEntityClass[$entityClass] = $blueprint;
    }

    public function forEntityName(string $entityName): ?EntityBlueprint
    {
        return $this->byEntityName[$entityName] ?? null;
    }

    /**
     * @param class-string<Entity> $entityClass
     */
    public function forEntityClass(string $entityClass): ?EntityBlueprint
    {
        return $this->byEntityClass[$entityClass] ?? null;
    }

    public function reset(): void
    {
        $this->byEntityName = [];
        $this->byEntityClass = [];
    }
}
