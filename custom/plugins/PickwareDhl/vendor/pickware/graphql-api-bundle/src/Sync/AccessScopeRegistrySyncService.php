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

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeDefinition;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistry;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistryValidator;
use Pickware\LockingBundle\Lock\LockHandler;
use Pickware\LockingBundle\Lock\StaticLockIdProvider;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Lazy access-scope registry sync. Compares the in-process scope registry
 * with the persisted catalog in `pickware_graphql_access_scope` and
 * brings the two into agreement under a global advisory lock.
 *
 * Called at the very start of every GraphQL request: if the global stale
 * marker is set, the request thread runs the sync inline before
 * resolving the token. The sync runs fail-closed — on any failure
 * (validation, lock acquisition, DB error) the calling endpoint MUST
 * abort the GraphQL operation rather than serving stale data.
 *
 * The sync is idempotent: concurrent workers are serialised by the
 * named application lock from `pickware/locking-bundle`, and the second
 * worker's re-check of the stale marker means it returns without
 * touching the DB.
 */
final class AccessScopeRegistrySyncService
{
    public const LOCK_ID = 'pickware-graphql-access-scope-registry-sync';

    public function __construct(
        private readonly GraphQLAccessScopeRegistry $registry,
        private readonly GraphQLAccessScopeRegistryValidator $validator,
        private readonly AccessScopeReconciler $reconciler,
        private readonly AccessScopeRegistryStaleMarker $staleMarker,
        private readonly EntityManager $entityManager,
        private readonly LockHandler $lockHandler,
    ) {}

    /**
     * No-op when the marker is not set; otherwise runs {@see sync()} under
     * the registry lock. Use this from request entry points; use
     * {@see sync()} only when you explicitly want unconditional sync
     * (CLI command, integration tests).
     */
    public function syncIfStale(Context $context): void
    {
        if (!$this->staleMarker->isStale()) {
            return;
        }

        $this->sync($context);
    }

    /**
     * Runs the reconciliation under the registry lock regardless of the
     * stale marker. Re-checks the marker inside the lock so the second
     * concurrent caller sees the cleared flag and exits without
     * re-applying the same diff.
     */
    public function sync(Context $context): void
    {
        $this->lockHandler->lockPessimistically(
            new StaticLockIdProvider(self::LOCK_ID),
            function() use ($context): void {
                if (!$this->staleMarker->isStale()) {
                    // Another worker already won the lock and reconciled
                    // the registry while we were waiting. The marker is
                    // only cleared after a successful run, so seeing a
                    // cleared marker here means a successful
                    // reconciliation already happened.
                    return;
                }

                $registeredScopes = $this->registry->all();
                // Re-validate even though the compiler pass already did
                // — a hot-reloaded service container or a partial cache
                // hit could leave the registry in an unvalidated state.
                $this->validator->validate($registeredScopes);

                $persistedScopes = $this->entityManager
                    ->findBy(PickwareGraphqlAccessScopeDefinition::class, new Criteria(), $context)
                    ->getElements();

                $plan = $this->reconciler->plan($registeredScopes, $persistedScopes);

                // The persisted catalog is system-owned bookkeeping that the
                // controller reconciles on behalf of the calling principal
                // (any authenticated request can trigger the sync). Routing
                // the writes through SYSTEM_SCOPE keeps the registry consistent
                // even when the caller's source has no DAL write privileges
                // for `pickware_graphql_access_scope` (e.g. a plain admin
                // user whose request is about to be rejected with UNAUTHORIZED
                // by the token resolver).
                $context->scope(Context::SYSTEM_SCOPE, function(Context $systemContext) use ($plan): void {
                    if ($plan->upserts !== []) {
                        $this->entityManager->upsert(
                            PickwareGraphqlAccessScopeDefinition::class,
                            $plan->upserts,
                            $systemContext,
                        );
                    }

                    if ($plan->deletionIds !== []) {
                        $this->entityManager->delete(
                            PickwareGraphqlAccessScopeDefinition::class,
                            $plan->deletionIds,
                            $systemContext,
                        );
                    }
                });

                $this->staleMarker->clearStale();
            },
        );
    }
}
