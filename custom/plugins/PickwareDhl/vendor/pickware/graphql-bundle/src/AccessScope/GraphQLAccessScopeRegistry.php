<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Read-only catalog of all registered {@see GraphQLAccessScope} services,
 * built by {@see GraphQLAccessScopeRegistryFactory} after validation. Lookup
 * by technical name and by FQCN must return the same instance.
 *
 * The lazy access-scope sync walks this registry to reconcile the
 * persisted `pickware_graphql_access_scope` table; the schema directive
 * builder walks it to translate exposure / mutation scope class
 * references into capability strings.
 */
#[Exclude]
final class GraphQLAccessScopeRegistry
{
    /**
     * @param array<string, GraphQLAccessScope> $byTechnicalName
     * @param array<class-string<GraphQLAccessScope>, GraphQLAccessScope> $byClass
     */
    public function __construct(
        private readonly array $byTechnicalName,
        private readonly array $byClass,
    ) {}

    /**
     * @return list<GraphQLAccessScope>
     */
    public function all(): array
    {
        return array_values($this->byTechnicalName);
    }

    public function byTechnicalName(string $technicalName): ?GraphQLAccessScope
    {
        return $this->byTechnicalName[$technicalName] ?? null;
    }

    /**
     * @param class-string<GraphQLAccessScope> $class
     */
    public function byClass(string $class): ?GraphQLAccessScope
    {
        return $this->byClass[$class] ?? null;
    }

    public function hasTechnicalName(string $technicalName): bool
    {
        return isset($this->byTechnicalName[$technicalName]);
    }

    /**
     * @param class-string<GraphQLAccessScope> $class
     */
    public function hasClass(string $class): bool
    {
        return isset($this->byClass[$class]);
    }
}
