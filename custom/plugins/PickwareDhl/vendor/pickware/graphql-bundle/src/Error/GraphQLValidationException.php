<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown when an incoming request value is structurally invalid before
 * the resolver can operate on it. Examples: an unparseable Relay global
 * ID, a malformed cursor, an enum value that does not match the schema.
 *
 * Surfaces to the client as `extensions.code = "BAD_REQUEST"`. Callers
 * should use {@see extensions()} to attach the offending field path or
 * input name when known so client developers can fix the request without
 * reading server logs.
 */
#[Exclude]
final class GraphQLValidationException extends AbstractClientFacingException
{
    public const CODE = 'BAD_REQUEST';
}
