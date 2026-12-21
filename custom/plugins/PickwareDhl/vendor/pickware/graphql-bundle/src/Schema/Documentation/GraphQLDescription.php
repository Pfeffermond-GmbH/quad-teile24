<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Documentation;

use Attribute;
use Pickware\GraphqlBundle\Exposure\ConnectionResolver;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLInputObject;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

/**
 * Authors the GraphQL `description` slot of the declaration this attribute
 * is attached to. The single canonical attribute across the bundle — used
 * on:
 *
 *  - Owned `BackedEnum` classes (the enum type description)
 *  - Owned enum cases (per-value description)
 *  - {@see FieldResolver} and
 *    {@see ConnectionResolver}
 *    implementations (their `resolve` / `connection` method)
 *  - Top-level {@see Mutation}
 *    method parameters
 *  - {@see GraphQLInputObject}
 *    classes (the input type description)
 *  - Properties of `GraphQLInputObject` classes (per-input-field
 *    description)
 *
 * For entity-type and DAL-field descriptions the source of truth is the
 * `description()` / `fieldDescriptions()` methods on the
 * {@see EntityExposure}, because DAL
 * fields have no PHP-level symbol to attach an attribute to. Mutation
 * methods themselves continue to use GraphQLite's `#[Mutation(description:
 * '…')]` for the same locality reason — adding `#[GraphQLDescription]`
 * *on top of* that on the same method is a build error.
 *
 * Semantics:
 *
 *  - A non-null string is emitted as the `description` of the declaration.
 *    Markdown (CommonMark) is allowed; webonyx serializes multi-line
 *    strings as block strings (`"""…"""`).
 *  - Passing `null` is the explicit "no description" opt-out. It satisfies
 *    the schema-build-time strictness check and emits no `description`
 *    key (clean introspection, not `description: ""`).
 *
 * Strictness is enforced by the schema builder during
 * {@see SchemaBuilder::build()}, which
 * aggregates every missing or conflicting description into one
 * {@see SchemaDocumentationException}.
 */
#[Attribute(
    Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::TARGET_CLASS_CONSTANT,
)]
final class GraphQLDescription
{
    public function __construct(public readonly ?string $description) {}
}
