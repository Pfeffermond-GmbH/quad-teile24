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

use GraphQL\Error\ClientAware;
use Throwable;

/**
 * Marker interface for every exception whose message and `extensions.code`
 * MUST reach the client through the GraphQL response.
 *
 * Webonyx's default formatter masks any exception that does not implement
 * {@see ClientAware} as `Internal server error`, swallowing its real
 * message. Domain code that wants its message visible to
 * the API client therefore implements this interface — or extends
 * {@see AbstractClientFacingException} which does the boilerplate.
 *
 * Anything that does not implement it is treated as a server-side bug
 * by {@see GraphQLErrorFormatter} and surfaces as a generic
 * `INTERNAL` error with the original message logged separately and a
 * stable `requestId` for correlation.
 */
interface ClientFacingException extends ClientAware, Throwable
{
    /**
     * Stable machine-readable error code surfaced as `extensions.code`
     * on the GraphQL error entry. Should be SCREAMING_SNAKE_CASE per the
     * Apollo Server convention so client code can switch on it without
     * locale-sensitive string parsing.
     */
    public function code(): string;

    /**
     * Optional structured payload merged into the `extensions` map on
     * the GraphQL error entry. Limited to JSON-serialisable scalars so
     * the response stays a flat document.
     *
     * @return array<string, scalar|array<array-key, scalar>|null>
     */
    public function extensions(): array;
}
