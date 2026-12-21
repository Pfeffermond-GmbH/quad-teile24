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

use BackedEnum;
use LogicException;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Cache\SchemaBlueprint;
use Pickware\GraphqlBundle\Query\GraphQLOutputObject;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Declarative scalar field contributed by an
 * {@see EntityExposureExtension} or, since the addition of
 * {@see EntityExposure::addedScalarFields()}, by the owning
 * exposure itself. Lets a bundle add a brand-new field to a
 * GraphQL type without rewriting the DAL-driven scalar surface.
 *
 * Two-half representation:
 *
 * - schema-shape half (`graphqlName`, `kind`, `nonNull`,
 *   `deprecationReason`) is materialised into the
 *   {@see SchemaBlueprint} at compile time
 *   so the SDL is byte-stable across cold and warm rebuilds;
 * - runtime half (`resolver`) is kept on the declaring service and looked
 *   up by {@see SchemaBuilder} when the
 *   webonyx schema is materialised.
 *
 * Splitting the halves keeps the blueprint `var_export()`-able (the
 * compiled-schema cache constraint) while letting resolvers stay
 * first-class DI services.
 *
 * `eagerLoad` lets the field's declaration carry its own data dependency
 * so the resolver does not lazy-load an association per row. The compiler
 * pass unions every entry into the owning entity's
 * {@see EntityExposure::eagerLoadAssociations()}.
 */
#[Exclude]
final class AddedScalarField
{
    /**
     * @param list<string> $eagerLoad DAL association property names this
     *        field's resolver requires preloaded on the parent entity.
     *        Merged into the entity blueprint's eager-load set so the
     *        default Connection / single-entity loaders fetch them in
     *        one round trip.
     * @param class-string<BackedEnum>|null $enumClass Required when
     *        `$kind` is {@see ScalarKind::Enum}.
     * @param class-string<GraphQLOutputObject>|null $outputObjectClass
     *        Required when `$kind` is {@see ScalarKind::OutputObjectList}:
     *        the class of each entry of the list the resolver returns.
     * @param string|null $filterPropertyPath DAL criteria path that a `filter`
     *        on this field is applied to. Null means the DAL property with the
     *        same name as the field. Set it when the entity has no such
     *        property, e.g. `state.technicalName` for a state field. Enum
     *        filter values are compared by their backing value.
     */
    public function __construct(
        public readonly string $graphqlName,
        public readonly ScalarKind $kind,
        public readonly bool $nonNull,
        public readonly FieldResolver $resolver,
        public readonly ?string $deprecationReason = null,
        public readonly ?string $enumClass = null,
        public readonly bool $filterable = false,
        public readonly array $eagerLoad = [],
        public readonly ?GraphQlApiVersion $sinceVersion = null,
        public readonly ?GraphQlApiVersion $removedInVersion = null,
        public readonly ?string $filterPropertyPath = null,
        public readonly ?string $outputObjectClass = null,
    ) {
        if (($kind === ScalarKind::OutputObjectList) !== ($outputObjectClass !== null)) {
            throw new LogicException(sprintf('The added field "%s" needs an output object class exactly when its kind is %s.', $graphqlName, ScalarKind::OutputObjectList->name));
        }
        if ($kind === ScalarKind::OutputObjectList && $filterable) {
            throw new LogicException(sprintf('The added field "%s" lists output objects and cannot be filterable.', $graphqlName));
        }
    }
}
