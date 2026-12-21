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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Plain data object carrying the diff produced by
 * {@see AccessScopeReconciler::plan()}: which `pickware_graphql_access_scope`
 * rows must be created or updated, and which IDs must be deleted, to
 * mirror the registered scope set.
 *
 * `upserts` payloads are shaped for `EntityManager::upsert()` —
 * existing rows reuse their persisted UUID; new rows include a freshly
 * generated UUID under `id`.
 */
#[Exclude]
final readonly class AccessScopeReconciliationPlan
{
    /**
     * @param list<array{id: string, technicalName: string, readAclPrivileges: list<string>, writeAclPrivileges: list<string>, deprecated: bool, replacementTechnicalName: string|null}> $upserts
     * @param list<string> $deletionIds
     */
    public function __construct(
        public array $upserts,
        public array $deletionIds,
    ) {}

    public function isEmpty(): bool
    {
        return $this->upserts === [] && $this->deletionIds === [];
    }
}
