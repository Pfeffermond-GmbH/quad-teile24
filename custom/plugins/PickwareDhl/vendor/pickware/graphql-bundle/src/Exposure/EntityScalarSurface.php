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

use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;

/**
 * The "what scalars does this DAL entity contribute to a GraphQL type"
 * contract — extracted from {@see EntityExposure} so the same compiler
 * pipeline can drive both a standalone exposure (where B *is* the type)
 * and an {@see InlinedAssociationExposureExtension} (where B's scalars
 * are flattened onto a parent type A).
 *
 * Implementations describe a DAL entity's scalar surface declaratively;
 * the compiler walks the entity's {@see EntityDefinition} and applies
 * these declarations to produce the final set of scalar
 * {@see FieldBlueprint}s.
 *
 * Semantics of {@see hiddenFields()} / {@see allowListFields()} mirror
 * {@see EntityExposure} exactly: the two are mutually exclusive, and the
 * compiler-pass invariants documented on {@see EntityExposure} apply
 * uniformly to every implementer.
 */
interface EntityScalarSurface
{
    /**
     * @return class-string<EntityDefinition<Entity>> The DAL entity definition whose
     *                                        scalar surface this implementer describes.
     */
    public function definition(): string;

    /**
     * DAL property names excluded from the contributed scalar set.
     * Only consulted when {@see allowListFields()} returns `null`; the
     * two methods are mutually exclusive.
     *
     * @return list<string>
     */
    public function hiddenFields(): array;

    /**
     * Optional scalar allow-list pinning the published surface. When
     * non-null, only the listed DAL scalar property names are kept;
     * every other scalar is dropped, regardless of {@see hiddenFields()}.
     *
     * @return list<string>|null
     */
    public function allowListFields(): ?array;

    /**
     * Public GraphQL field names keyed by DAL property name. The renamed
     * field keeps its original DAL binding, nullability, filterability,
     * FK encoding and version metadata; only the schema-visible field name
     * changes. On an {@see EntityExposure} a key may also name a DAL
     * association.
     *
     * @return array<string, string>
     */
    public function renamedFields(): array;

    /**
     * Per-field deprecation reasons keyed by GraphQL field name. The
     * compiler attaches a `@deprecated(reason: ...)` directive to each
     * matching scalar.
     *
     * @return array<string, string>
     */
    public function deprecatedFields(): array;

    /**
     * Per-field appearance versions keyed by GraphQL field name. Fields
     * not listed are visible from the first version onward (the default).
     *
     * @return array<string, GraphQlApiVersion>
     */
    public function fieldSinceVersions(): array;

    /**
     * Per-field removal versions keyed by GraphQL field name. Fields not
     * listed are never removed (the default). Fields scheduled for
     * removal should typically also be listed in {@see deprecatedFields()}
     * so clients see a deprecation warning before the version that drops
     * them.
     *
     * @return array<string, GraphQlApiVersion>
     */
    public function fieldRemovedInVersions(): array;
}
