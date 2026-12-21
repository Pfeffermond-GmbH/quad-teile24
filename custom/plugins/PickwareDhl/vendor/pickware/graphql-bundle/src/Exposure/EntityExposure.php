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

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Pagination\DefaultSortResolver;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;

/**
 * Declaration of how a single DAL entity is exposed in the unified GraphQL
 * schema. Implementations are tagged with
 * {@see PickwareGraphqlBundle::ENTITY_EXPOSURE_TAG}
 * and discovered automatically via Symfony autoconfiguration.
 *
 * Each method describes a single decision documented in the GraphQL Decision
 * Record (referenced by Dn). Implementations should generally extend
 * {@see AbstractEntityExposure} and only override the methods that diverge
 * from the defaults.
 */
interface EntityExposure extends EntityScalarSurface
{
    /**
     * @return class-string<EntityDefinition<Entity>> The DAL entity definition this
     *                                        exposure owns.
     */
    public function definition(): string;

    /**
     * Human-readable description of the GraphQL type generated for this
     * entity. Emitted into the schema's `description` slot for the type
     * and surfaced verbatim by introspection / GraphiQL / codegen.
     *
     * Markdown (CommonMark) is permitted; webonyx serialises multi-line
     * strings as block strings (`"""…"""`). English only — schema
     * descriptions follow developer-doc conventions, not user-facing
     * wording rules.
     *
     * Return `null` to explicitly opt out (no `description` key emitted).
     * Returning a string that satisfies neither — i.e. an empty/whitespace
     * value — is a schema-build error; the engine intentionally does not
     * silently coerce empty strings into "no description".
     *
     * Type-level descriptions can ONLY be set by the owning exposure;
     * {@see EntityExposureExtension} contributions MUST NOT supply one
     * (enforced at schema-build time).
     */
    public function description(): ?string;

    /**
     * Per-field descriptions, keyed by **public** field name (post-rename,
     * post-flatten, post-inline). The schema-build walk requires exactly
     * one entry per emitted scalar / renamed / added-scalar field, and one
     * entry per `FieldResolver` / `ConnectionResolver` that is wired via
     * {@see fieldOverrides()} or {@see listResolver()} *only when the
     * resolver method does not carry its own
     * {@see GraphQLDescription}
     * attribute*. The attribute always wins; supplying both is a build
     * error (single source of truth).
     *
     * Associations are NOT documentable. Mentioning an association key
     * here is a schema-build error.
     *
     * Mutations and their arguments and input-object types are documented
     * elsewhere (via `#[Mutation(description: …)]` / `#[GraphQLDescription]`
     * on the controller method, its parameters, and the input class /
     * property). This array carries only descriptions for fields that
     * actually appear on the entity's read type.
     *
     * A `null` value means the explicit "no description" opt-out and
     * satisfies the strictness check the same way `null` does everywhere
     * else.
     *
     * Stale keys — keys with no matching emitted field — are a build
     * error so that field renames / removals never leave drifting docs
     * behind.
     *
     * @return array<string, ?string>
     */
    public function fieldDescriptions(): array;

    /**
     * Optional GraphQL type name override. Defaults to the entity name in
     * PascalCase (e.g. `product` → `Product`). Useful when the DAL name would
     * collide with another bundle's exposure or when a public name is more
     * idiomatic.
     */
    public function typeName(): ?string;

    /**
     * Optional override for the plural GraphQL root list field name.
     * Defaults to the camel-cased singular type name with a trailing `s`
     * (e.g. `Product` → `products`). Override when naive English pluralization
     * is wrong (e.g. `Currency` → `currencies`, `Category` → `categories`).
     * The override applies only to the root list field; filter input and
     * connection type names are still derived from the singular {@see typeName()}.
     */
    public function listName(): ?string;

    /**
     * DAL field names hidden from the GraphQL type entirely.
     * Hidden fields are excluded from filtering, sorting and projection.
     * Only consulted when {@see allowListFields()} returns `null`; the two
     * methods are mutually exclusive (the compiler pass enforces this).
     *
     * @return list<string>
     */
    public function hiddenFields(): array;

    /**
     * Optional scalar allow-list. When non-null, ONLY the listed DAL
     * scalar property names appear on the generated type — every other
     * scalar is dropped, regardless of {@see hiddenFields()}.
     *
     * Useful for types whose published surface must not move with the
     * underlying DAL (Shopware-core types in particular: a new column
     * shipped by an upstream Shopware release would otherwise leak into
     * the public schema on the next deploy).
     *
     * Semantics:
     *  - `null`   → deny-list mode; {@see hiddenFields()} applies.
     *  - `[]`     → expose no scalars (associations are still emitted
     *               when their target type is exposed, and
     *               {@see EntityExposureExtension::addedScalarFields()}
     *               are still appended).
     *  - `[...]`  → expose exactly these DAL scalar property names.
     *
     * Scope is **scalar-only**: associations are governed solely by
     * whether their target entity has a registered exposure. Per-bundle
     * `addedScalarFields()` are exempt from the allow-list because they
     * never come from the DAL walk.
     *
     * Compile-time invariants enforced by the compiler pass:
     *  - non-null `allowListFields()` and non-empty `hiddenFields()` are
     *    mutually exclusive.
     *  - every key of `deprecatedFields()` / `fieldOverrides()` must
     *    appear in `allowListFields()` when set.
     *
     * @return list<string>|null
     */
    public function allowListFields(): ?array;

    /**
     * Per-field GraphQL type / resolver overrides keyed by DAL field name
     * Each value MUST implement {@see FieldResolver}; the
     * compiler pass enforces the type at build time.
     *
     * @return array<string, FieldResolver>
     */
    public function fieldOverrides(): array;

    /**
     * Optional whole-list resolver, used to short-circuit the default
     * Connection resolver with a hand-tuned implementation.
     * Returning `null` keeps the auto-generated resolver.
     */
    public function listResolver(): ?ConnectionResolver;

    /**
     * Row-level authorization: implementations must fail closed, and two read paths the framework cannot narrow are
     * on the implementer — see the bundle's README, "Row-level authorization (read criteria filters)".
     *
     * @return list<Filter>
     */
    public function readCriteriaFilters(Context $context): array;

    /**
     * DAL extension classes whose fields are flattened onto the parent type
     * Cross-bundle contributions go through
     * {@see EntityExposureExtension} instead.
     *
     * @return list<class-string>
     */
    public function flattenExtensions(): array;

    /**
     * DAL associations to always preload when this entity is loaded by the
     * default Connection resolver. Can also be reached through the
     * `eagerLoad` extension hint of {@see EntityExposureExtension}.
     *
     * @return list<string>
     */
    public function eagerLoadAssociations(): array;

    /**
     * Field names that MUST NOT appear in the auto-generated `<Name>FilterInput`
     * Custom-fields and `JsonField` columns are auto-excluded; this
     * list is for additional restrictions (sensitive data, expensive joins).
     *
     * @return list<string>
     */
    public function nonFilterableFields(): array;

    /**
     * Default sort applied when the client does not provide a `sort` argument.
     * Implementations should return a list of `['field' => string, 'direction'
     * => 'ASC'|'DESC']` entries. When an exposure returns an empty list, the
     * compiler falls back via
     * {@see DefaultSortResolver} to
     * `createdAt DESC, id ASC` when both DAL properties exist, to `id ASC`
     * when only `id` exists, and otherwise to no default sort.
     *
     * @return list<array{field: string, direction: 'ASC'|'DESC'}>
     */
    public function defaultSort(): array;

    /**
     * Opt-in keyset cursor specification. Returning a non-null value
     * switches the auto-generated Connection from offset cursors to keyset
     * cursors driven by the named columns.
     */
    public function keysetSort(): ?KeysetSpec;

    /**
     * GraphQLite controller services that contribute custom mutations targeting
     * this entity. Each entry must reference a service id whose class
     * uses GraphQLite's `#[Mutation]` attributes.
     *
     * @return list<string>
     */
    public function customMutations(): array;

    /**
     * Read access scopes protecting every read field on the
     * generated type. Returning multiple scopes models OR semantics so a
     * cross-feature entity (e.g. products belonging to several feature
     * scopes) can be reached by tokens holding any of the listed
     * read capabilities. Custom field resolvers and extension-added
     * scalar fields inherit these scopes.
     *
     * Returning an empty list makes the entity readable by every token:
     * Shopware does not check read privileges for reads made from PHP
     * code.
     *
     * @return list<class-string<GraphQLAccessScope>>
     */
    public function readAccessScopes(): array;

    /**
     * Brand-new scalar fields contributed directly by the owning exposure
     * (e.g. derived values such as a state machine's technical name,
     * computed labels, formatted dates). Mirrors
     * {@see EntityExposureExtension::addedScalarFields()} so the owning
     * bundle can declare derived scalars without spawning a same-bundle
     * companion extension.
     *
     * Keyed by GraphQL field name. Names MUST NOT collide with any
     * existing owner / extension field; collisions are rejected by the
     * compiler pass. The allow-list governed by {@see allowListFields()}
     * does NOT touch entries returned here — synthetic scalars are
     * declarative opt-ins, not DAL-derived.
     *
     * @return array<string, AddedScalarField>
     */
    public function addedScalarFields(): array;

    /**
     * Brand-new to-many Relay Connection fields contributed directly by
     * the owning exposure, pointing at another exposed entity type but NOT
     * backed by a DAL association (e.g. a customer's orders, reachable only
     * through a join row). The connection-analogue of
     * {@see addedScalarFields()}: each entry pairs the schema shape with a
     * runtime {@see AddedConnectionFieldResolver}.
     *
     * Keyed by GraphQL field name. Names MUST NOT collide with any existing
     * owner scalar / association / added-scalar field; collisions are
     * rejected at schema-compile time. Like associations, these fields are
     * not documentable via {@see fieldDescriptions()}.
     *
     * @return array<string, AddedConnectionField>
     */
    public function addedConnectionFields(): array;

    /**
     * Keyed by GraphQL field name; shares the type's field-name namespace like {@see addedConnectionFields()}.
     *
     * @return array<string, AddedToOneAssociationField>
     */
    public function addedToOneAssociationFields(): array;

    /**
     * GraphQL names of the fields this type does not have in the given deployment's schema, so they disappear from it
     * (and from the type's filter input) like a field outside its version window. Any field of the type qualifies,
     * including those an extension contributes, except the generated `id`.
     *
     * @return list<string>
     */
    public function hiddenFieldsIn(GraphQlDeployment $deployment): array;

    /**
     * GraphQL API version in which this entity's type first appears.
     * Returning `null` (the default) means the type is present from the
     * very first version onward — the lowest-overhead default that fits
     * 95% of cases.
     *
     * Authors only set this for entities that should NOT be visible in
     * earlier already-cut versions (rare: typically only when introducing
     * a whole new bundle alongside a quarterly release).
     */
    public function sinceVersion(): ?GraphQlApiVersion;

    /**
     * GraphQL API version in which this entity's type is removed.
     * Returning `null` (the default) means the type is never removed.
     *
     * Setting this also schedules every field on the type for removal;
     * for partial type removal use {@see fieldRemovedInVersions()} on the
     * specific fields instead.
     */
    public function removedInVersion(): ?GraphQlApiVersion;
}
