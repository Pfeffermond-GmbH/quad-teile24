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

/**
 * Materializes the {@see GraphQLAccessScopeRegistry} from the tagged
 * services collected by the access-scope compiler pass. Validates the full
 * set with {@see GraphQLAccessScopeRegistryValidator} so the runtime can
 * trust the catalog.
 *
 * Validation runs both at container compile time (compiler pass) and again
 * here to catch hot-reloaded service containers that bypassed the compile
 * step. The cost of running it twice is negligible compared to the safety
 * of always failing closed.
 */
final class GraphQLAccessScopeRegistryFactory
{
    /**
     * @param iterable<GraphQLAccessScope> $scopes
     */
    public function __construct(
        private readonly iterable $scopes,
        private readonly GraphQLAccessScopeRegistryValidator $validator,
    ) {}

    public function build(): GraphQLAccessScopeRegistry
    {
        $byTechnicalName = [];
        $byClass = [];
        $materialised = [];
        foreach ($this->scopes as $scope) {
            $materialised[] = $scope;
            $byTechnicalName[$scope->technicalName()] = $scope;
            $byClass[$scope::class] = $scope;
        }

        $this->validator->validate($materialised);

        return new GraphQLAccessScopeRegistry($byTechnicalName, $byClass);
    }
}
