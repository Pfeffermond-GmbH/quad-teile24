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

use Pickware\GraphqlBundle\AccessScope\AccessScopeCapabilityResolver;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessCapability;
use Pickware\GraphqlBundle\AccessScope\ScopeAuthorizationService;
use Pickware\GraphqlBundle\AccessScope\ScopeGuardedResolver;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;

/**
 * A field reaching an exposed entity type is gated by that type's read scopes and feature flag exactly like the
 * type's root fields, so a token cannot read a type through another field that it cannot query directly.
 */
final readonly class TargetTypeGuard
{
    public function __construct(
        private EntityBlueprintRegistry $entityBlueprintRegistry,
        private ScopeAuthorizationService $scopeAuthorizationService,
        private AccessScopeCapabilityResolver $scopeCapabilityResolver,
    ) {}

    /**
     * @param array<string, mixed> $fieldDefinition
     * @return array<string, mixed>
     */
    public function guard(array $fieldDefinition, string $targetEntityName): array
    {
        $targetBlueprint = $this->entityBlueprintRegistry->forEntityName($targetEntityName);
        if ($targetBlueprint?->featureFlag !== null) {
            $fieldDefinition[FeatureFlagDirective::CONFIG_KEY] = $targetBlueprint->featureFlag;
        }
        if ($targetBlueprint === null || $targetBlueprint->readAccessScopes === []) {
            return $fieldDefinition;
        }

        $readCapabilities = $this->scopeCapabilityResolver->readCapabilities(
            $targetBlueprint->readAccessScopes,
            sprintf('EntityExposure %s', $targetBlueprint->exposureClass),
        );
        $fieldDefinition['resolve'] = ScopeGuardedResolver::anyOf(
            $this->scopeAuthorizationService,
            $readCapabilities,
            $fieldDefinition['resolve'],
        );
        $fieldDefinition['requiresScopes'] = [
            'anyOf' => array_map(
                static fn(GraphQLAccessCapability $capability): string => $capability->toString(),
                $readCapabilities,
            ),
            'allOf' => [],
        ];

        return $fieldDefinition;
    }
}
