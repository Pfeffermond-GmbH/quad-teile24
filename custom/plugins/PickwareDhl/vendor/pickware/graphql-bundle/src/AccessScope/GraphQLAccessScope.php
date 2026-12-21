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

use Pickware\GraphqlBundle\PickwareGraphqlBundle;

/**
 * Public GraphQL capability declaration. Each implementation describes one
 * feature/use-case-based scope (e.g. `supplier_orders`, `goods_receipts`,
 * `warehouse_stock`) that an API token can be granted at either
 * {@see AccessLevel::Read} or {@see AccessLevel::Write}.
 *
 * Scopes are NOT bundle-shaped: a single scope groups all DAL ACL privileges
 * required to complete the underlying business workflow, even if those
 * privileges live in multiple Shopware bundles.
 *
 * Implementations are tagged with
 * {@see PickwareGraphqlBundle::ACCESS_SCOPE_TAG} and discovered automatically
 * via Symfony autoconfiguration.
 *
 * No labels, descriptions, snippets, or display names live on this interface
 * by design. The Administration UI surfaces raw {@see technicalName()}
 * strings.
 */
interface GraphQLAccessScope
{
    /**
     * Stable public capability identifier (e.g. `supplier_orders`). Combined
     * with the {@see AccessLevel} suffix it forms the public capability
     * string `supplier_orders:read` / `supplier_orders:write` exposed via the
     * `@requiresScopes` directive.
     */
    public function technicalName(): string;

    /**
     * Shopware ACL privileges granted to a token role for the read level.
     *
     * @return non-empty-list<string>
     */
    public function readAclPrivileges(): array;

    /**
     * Shopware ACL privileges granted IN ADDITION to {@see readAclPrivileges()}
     * for the write level. Persisted assignments at write level expand to
     * `read + write` privileges during role sync.
     *
     * @return non-empty-list<string>
     */
    public function writeAclPrivileges(): array;

    /**
     * `true` when this scope is being phased out. Deprecated scopes still
     * authorize existing assignments but cannot be newly assigned. The
     * Administration UI hides them in the assignment picker.
     */
    public function deprecated(): bool;

    /**
     * Optional pointer to the non-deprecated scope that replaces this one.
     * The registry validator enforces that the referenced scope exists and
     * is not itself deprecated.
     */
    public function replacementTechnicalName(): ?string;
}
