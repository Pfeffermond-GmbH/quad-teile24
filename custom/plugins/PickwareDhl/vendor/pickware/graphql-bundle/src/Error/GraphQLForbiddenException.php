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

use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by ACL-aware resolvers (root or per-field) when the active
 * principal lacks the Shopware right declared by the
 * {@see EntityExposure} for the
 * accessed object or field.
 *
 * Per the field that triggered the denial resolves to
 * `null` and a single error entry is appended to `errors[]`. Sibling
 * fields and other top-level operations continue to execute. Any
 * forbidden field MUST therefore be modeled as nullable in the
 * generated schema (the schema compiler enforces this for per-field
 * ACL declarations).
 *
 * `extensions` should always include the missing right (`requiredRight`)
 * so client developers can correlate the failure with their token's
 * granted rights without reading server logs.
 */
#[Exclude]
final class GraphQLForbiddenException extends AbstractClientFacingException
{
    public const CODE = 'FORBIDDEN';

    public static function forRight(string $requiredRight, ?string $resourceLabel = null): self
    {
        $message = $resourceLabel === null ? sprintf('Missing right "%s".', $requiredRight) : sprintf('Missing right "%s" required to access %s.', $requiredRight, $resourceLabel);

        return new self($message, ['requiredRight' => $requiredRight]);
    }

    public static function forMissingFeature(string $requiredFeature): self
    {
        return new self(
            sprintf('The feature "%s" is not enabled for this shop. Please upgrade your plan to use it.', $requiredFeature),
            ['requiredFeature' => $requiredFeature],
        );
    }
}
