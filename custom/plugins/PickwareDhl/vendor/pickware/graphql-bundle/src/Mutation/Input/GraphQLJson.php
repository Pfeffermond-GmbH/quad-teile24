<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation\Input;

use Attribute;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Marks an `array` mutation argument or input-object DTO field as the
 * GraphQL `JSON` scalar (matching what the read side returns for opaque
 * JSON payloads). Use it for genuinely free-form maps — custom fields,
 * config blobs — where the key set is not known at schema-compile time
 * and a typed input object is therefore impossible.
 *
 * The framework {@see MutationFieldFactory advertises} the argument as
 * the `JSON` scalar and hands the decoded value straight to the
 * controller, so the client sends an inline object literal
 * (`customFields: { foo: "bar" }`) instead of a hand-escaped JSON
 * string. A JSON literal that is not an object or array (a bare scalar)
 * is rejected with `BAD_REQUEST`, so the annotated `array` parameter is
 * never handed a non-array value.
 *
 * Example:
 *
 * ```php
 * #[Mutation]
 * public function setSupplierOrderCustomFields(
 *     #[GraphQLId] string $id,
 *     #[GraphQLJson] array $customFields,
 *     Context $context,
 * ): SupplierOrderEntity { ... }
 * ```
 */
#[Exclude]
#[Attribute(Attribute::TARGET_PARAMETER)]
final class GraphQLJson
{
    public function __construct() {}
}
