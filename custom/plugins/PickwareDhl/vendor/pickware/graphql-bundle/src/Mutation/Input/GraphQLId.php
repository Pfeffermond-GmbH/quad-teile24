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
use Pickware\GraphqlBundle\Schema\GlobalId;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Marks a `string` mutation argument or input-object DTO field as a
 * Relay-style global ID. The framework
 * {@see MutationFieldFactory uses this attribute} to advertise the
 * field as the GraphQL `ID` scalar (matching what the read side
 * returns) and to transparently decode incoming values via
 * {@see GlobalId::decode()} before handing them to the controller.
 *
 * Decoding is best-effort: a value that does not parse as a global ID
 * is forwarded as-is, so a client may also pass the raw DAL id during
 * development or migration. Once decoded, the controller method
 * receives the inner DAL id portion exactly as the surrounding ERP
 * services expect it.
 *
 * Example:
 *
 * ```php
 * #[Mutation]
 * public function cancelSupplierOrder(
 *     #[GraphQLId] string $id,
 *     Context $context,
 * ): SupplierOrderEntity { ... }
 * ```
 *
 * The attribute is intentionally a marker only; using a dedicated PHP
 * value object would force every consumer service to learn a new id
 * type, while this approach lets the rest of the codebase keep
 * exchanging plain id strings.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final class GraphQLId
{
    public function __construct() {}
}
