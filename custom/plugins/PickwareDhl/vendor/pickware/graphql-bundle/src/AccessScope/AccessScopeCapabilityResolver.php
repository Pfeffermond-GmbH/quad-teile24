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

use LogicException;

/**
 * Resolves {@see GraphQLAccessScope} class references declared on
 * `EntityExposure::readAccessScopes()` or `RequiresGraphQLAccessScopes`
 * mutation attributes into materialised
 * {@see GraphQLAccessCapability} value objects.
 *
 * Schema build time is the single seam where class references collapse
 * into capability strings; the runtime gate
 * ({@see ScopeAuthorizationService}) only ever compares normalized
 * `<technical_name>:<level>` strings.
 *
 * Unknown scope classes fail loudly: an exposure or mutation declaring
 * a scope class that is not registered in the
 * {@see GraphQLAccessScopeRegistry} indicates either a missing service
 * tag or a stale persisted reference. Schema build is the right place
 * to surface this since both the SDL contract and the runtime gate
 * would otherwise diverge.
 */
final readonly class AccessScopeCapabilityResolver
{
    public function __construct(
        private GraphQLAccessScopeRegistry $registry,
    ) {}

    /**
     * @param list<class-string<GraphQLAccessScope>> $scopeClasses
     * @return list<GraphQLAccessCapability>
     */
    public function readCapabilities(array $scopeClasses, string $sourceForError): array
    {
        return $this->materialise($scopeClasses, AccessLevel::Read, $sourceForError);
    }

    /**
     * @param list<class-string<GraphQLAccessScope>> $scopeClasses
     * @return list<GraphQLAccessCapability>
     */
    public function writeCapabilities(array $scopeClasses, string $sourceForError): array
    {
        return $this->materialise($scopeClasses, AccessLevel::Write, $sourceForError);
    }

    /**
     * @param list<class-string<GraphQLAccessScope>> $scopeClasses
     * @return list<GraphQLAccessCapability>
     */
    private function materialise(array $scopeClasses, AccessLevel $level, string $sourceForError): array
    {
        $capabilities = [];
        foreach ($scopeClasses as $scopeClass) {
            $scope = $this->registry->byClass($scopeClass);
            if ($scope === null) {
                throw new LogicException(sprintf(
                    '%s references unregistered GraphQL access scope "%s". '
                    . 'Either tag the scope service or remove the reference.',
                    $sourceForError,
                    $scopeClass,
                ));
            }
            $capabilities[] = new GraphQLAccessCapability($scope->technicalName(), $level);
        }

        return $capabilities;
    }
}
