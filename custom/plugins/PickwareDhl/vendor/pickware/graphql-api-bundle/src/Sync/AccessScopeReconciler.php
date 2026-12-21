<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Sync;

use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeEntity;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Pure diff between the in-process
 * {@see GraphQLAccessScope} registry and the persisted
 * `pickware_graphql_access_scope` rows.
 *
 * Reconciliation rules:
 *  - registered scopes are upserted (existing rows keep their UUID; new
 *    ones are minted with {@see Uuid::randomHex()});
 *  - persisted rows whose technical name is no longer registered are
 *    queued for deletion (this includes formerly-deprecated scopes that
 *    have been entirely removed from the registry);
 *  - persisted deprecated scopes that are still registered are kept
 *    as-is so existing token assignments remain authorized.
 *
 * Pure with no DB / DI dependencies — easy to unit-test independently of
 * the orchestrator.
 */
final class AccessScopeReconciler
{
    /**
     * @param iterable<GraphQLAccessScope> $registeredScopes
     * @param iterable<PickwareGraphqlAccessScopeEntity> $persistedScopes
     */
    public function plan(iterable $registeredScopes, iterable $persistedScopes): AccessScopeReconciliationPlan
    {
        $persistedByTechnicalName = [];
        foreach ($persistedScopes as $persisted) {
            $persistedByTechnicalName[$persisted->getTechnicalName()] = $persisted;
        }

        $upserts = [];
        $registeredTechnicalNames = [];
        foreach ($registeredScopes as $scope) {
            $technicalName = $scope->technicalName();
            $registeredTechnicalNames[$technicalName] = true;

            $existing = $persistedByTechnicalName[$technicalName] ?? null;
            $upserts[] = [
                'id' => $existing?->getId() ?? Uuid::randomHex(),
                'technicalName' => $technicalName,
                'readAclPrivileges' => $scope->readAclPrivileges(),
                'writeAclPrivileges' => $scope->writeAclPrivileges(),
                'deprecated' => $scope->deprecated(),
                'replacementTechnicalName' => $scope->replacementTechnicalName(),
            ];
        }

        $deletionIds = [];
        foreach ($persistedByTechnicalName as $technicalName => $persisted) {
            if (!isset($registeredTechnicalNames[$technicalName])) {
                $deletionIds[] = $persisted->getId();
            }
        }

        return new AccessScopeReconciliationPlan($upserts, $deletionIds);
    }
}
