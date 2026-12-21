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

use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;

/**
 * Cross-bundle contribution to an existing {@see EntityExposure}.
 *
 * Implementations are tagged with
 * {@see PickwareGraphqlBundle::ENTITY_EXPOSURE_EXTENSION_TAG}.
 * They MUST NOT redefine fields owned by the target exposure; the compiler
 * pass detects collisions across owner + extensions and fails the build with
 * both source locations. When no exposure owns {@see targetDefinition()}, the
 * extension is dropped and contributes nothing to the schema.
 */
interface EntityExposureExtension
{
    /**
     * @return class-string<EntityDefinition<Entity>> The DAL entity definition whose
     *                                        type this extension contributes
     *                                        to.
     */
    public function targetDefinition(): string;

    /**
     * DAL extension classes (`Entity::addExtension(...)` mechanism) that
     * contribute fields flattened onto the target type by this bundle.
     *
     * @return list<class-string>
     */
    public function flattenExtensions(): array;

    /**
     * Public GraphQL field names keyed by DAL property name for the fields
     * this extension flattens via {@see flattenExtensions()}, so a DAL
     * extension's technical name (e.g. `pickwareErpFulfillmentOrders`)
     * does not leak into the schema. Same semantics as
     * {@see EntityExposure::renamedFields()}.
     *
     * @return array<string, string>
     */
    public function renamedFields(): array;

    /**
     * Per-field GraphQL type / resolver overrides keyed by DAL field name.
     *
     * @return array<string, FieldResolver>
     */
    public function fieldOverrides(): array;

    /**
     * Brand-new scalar fields contributed onto the target type, keyed by
     * GraphQL field name. Each entry combines the SDL shape (kind, nullability,
     * deprecation) with the runtime resolver. Names MUST NOT collide with
     * any existing owner / extension field; collisions are rejected by the
     * compiler pass.
     *
     * @return array<string, AddedScalarField>
     */
    public function addedScalarFields(): array;

    /**
     * Brand-new to-many Relay Connection fields contributed onto the target
     * type, pointing at another exposed entity type but NOT backed by a DAL
     * association. Mirrors {@see EntityExposure::addedConnectionFields()} so
     * a downstream bundle can attach a connection (e.g. `customer.orders`)
     * onto a type whose owner exposure lives in another bundle.
     *
     * Keyed by GraphQL field name. Names MUST NOT collide with any existing
     * owner / extension field; collisions are rejected at schema-compile
     * time.
     *
     * @return array<string, AddedConnectionField>
     */
    public function addedConnectionFields(): array;

    /**
     * GraphQL names of the fields this extension contributes that the type does not have in the given deployment's
     * schema. See {@see EntityExposure::hiddenFieldsIn()}.
     *
     * @return list<string>
     */
    public function hiddenFieldsIn(GraphQlDeployment $deployment): array;

    /**
     * Per-field descriptions for ONLY the fields this extension contributes
     * (its own `addedScalarFields()` and its own `fieldOverrides()`), keyed
     * by the public field name on the target type.
     *
     * Mentioning a field that is owned by the target exposure or by another
     * extension is a schema-build error (single-owner rule). Mentioning a
     * field that this extension does not actually contribute is also a
     * build error (stale-key check). Type-level descriptions are owned by
     * the target {@see EntityExposure} and MUST NOT be set here.
     *
     * For `FieldResolver` resolvers attached via {@see fieldOverrides()}
     * the canonical authoring surface is the
     * {@see GraphQLDescription}
     * attribute on the resolver class's resolve method; supplying both
     * the attribute and an entry here for the same field is a build error.
     *
     * A `null` value satisfies the strictness check as an explicit opt-out.
     *
     * @return array<string, ?string>
     */
    public function fieldDescriptions(): array;

    /**
     * GraphQLite mutation controller services contributed by this extension.
     * Mirrors {@see EntityExposure::customMutations()} on the owning exposure
     * so a downstream bundle can attach a mutation (e.g. `shipOrderCompletely`)
     * onto a type whose owner exposure lives in another bundle (e.g.
     * `OrderExposure` in `shopware-core-graphql-bundle`).
     *
     * Each entry must reference a service id whose class uses GraphQLite's
     * `#[Mutation]` attribute. Field-name uniqueness across owner and
     * extension contributions is enforced by the compiler pass.
     *
     * @return list<string>
     */
    public function customMutations(): array;
}
