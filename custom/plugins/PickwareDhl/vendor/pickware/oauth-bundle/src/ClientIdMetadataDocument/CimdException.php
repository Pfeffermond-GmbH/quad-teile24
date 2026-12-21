<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ClientIdMetadataDocument;

use Pickware\OAuthBundle\RemoteDocument\RemoteDocumentException;
use Throwable;

/**
 * Thrown when a Client ID Metadata Document (CIMD) cannot be resolved, validated, or trusted.
 */
class CimdException extends RemoteDocumentException
{
    public static function untrustedUrl(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_UNTRUSTED_URL, $previous);
    }

    public static function fetchFailed(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_FETCH_FAILED, $previous);
    }

    public static function invalidDocument(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_INVALID_DOCUMENT, $previous);
    }
}
