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
 * Thrown by the GraphQL endpoint when the calling principal cannot be
 * resolved to a valid wrapped Pickware GraphQL API token:
 *
 *  - request reached the endpoint without a Shopware Integration source
 *    (e.g. a normal admin user session),
 *  - the integration is not wrapped by a Pickware GraphQL API token,
 *  - the wrapping token is marked inactive.
 *
 * Surfaces as the GraphQL error code `UNAUTHORIZED`. The message is
 * intentionally generic so the exact reason (no token vs. inactive
 * token) is only visible in server logs, never on the wire.
 */
#[Exclude]
final class GraphQLUnauthorizedException extends AbstractClientFacingException
{
    public const CODE = 'UNAUTHORIZED';

    public static function nonWrappedPrincipal(): self
    {
        return new self('This endpoint requires a Pickware GraphQL API token.');
    }

    public static function inactiveToken(): self
    {
        return new self('This endpoint requires a Pickware GraphQL API token.');
    }
}
