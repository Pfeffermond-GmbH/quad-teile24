<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;

/**
 * Flattens the scalar surface of a related DAL entity B onto an existing
 * GraphQL type A. The related entity itself is NOT registered as a
 * standalone GraphQL Type — that role is reserved for
 * {@see EntityExposure}. Use this when B is conceptually part of A and
 * always reached through a single-cardinality association
 * (`OneToOneAssociationField` or `ManyToOneAssociationField`).
 *
 * Implementations are tagged with
 * {@see PickwareGraphqlBundle::INLINED_ASSOCIATION_EXTENSION_TAG} and
 * discovered automatically via Symfony autoconfiguration.
 *
 * When no {@see EntityExposure} owns {@see targetDefinition()}, the
 * extension is dropped and contributes nothing to the schema.
 *
 * Compile-time invariants enforced by the bundle:
 *  - {@see associationPropertyName()} must exist on A's `FieldCollection`
 *    and be a `OneToOneAssociationField` or `ManyToOneAssociationField`
 *    whose reference definition equals {@see definition()}.
 *  - {@see fieldNamePrefix()} may be empty when the inlined surface is
 *    pinned by {@see allowListFields()} and the resulting field names
 *    do not collide with A's own scalar surface; otherwise a non-empty
 *    prefix is required to keep the namespaces apart.
 *  - After applying the prefix, no inlined field may collide with an
 *    owner field, an extension field, or another inlined association's
 *    field on the same target type.
 *
 * Runtime semantics:
 *  - Every inlined scalar is rendered as nullable, because the
 *    association itself may be null on a given parent row even when the
 *    underlying DAL field is required.
 *  - The association is unioned into A's eager-load set so the inlined
 *    fields never trigger per-row lazy loads.
 *  - Inlined fields are NOT exposed in A's auto-generated filter input
 *    (filtering through an association requires a different mechanism).
 *  - Access scopes governing read access to the inlined fields are
 *    inherited from the owning {@see EntityExposure} of A. The inline
 *    extension does not declare its own.
 */
interface InlinedAssociationExposureExtension extends EntityScalarSurface
{
    /**
     * @return class-string<EntityDefinition<Entity>> The DAL definition of the
     *         entity A whose GraphQL type receives the flattened scalars.
     */
    public function targetDefinition(): string;

    /**
     * Property name on A's `FieldCollection` that points to B. Must
     * resolve to a `OneToOneAssociationField` or
     * `ManyToOneAssociationField` whose reference definition equals
     * {@see definition()}.
     */
    public function associationPropertyName(): string;

    /**
     * Prefix prepended to every inlined GraphQL field name. May be
     * empty when {@see allowListFields()} pins the inlined surface and
     * no resulting field collides with A's own scalars. The prefix is
     * applied to the GraphQL name produced by the bundle's standard
     * name resolver, so an unprefixed `firstName` with prefix `billing`
     * becomes `billingFirstName`; an empty prefix preserves the
     * original camelCase name as-is.
     */
    public function fieldNamePrefix(): string;
}
