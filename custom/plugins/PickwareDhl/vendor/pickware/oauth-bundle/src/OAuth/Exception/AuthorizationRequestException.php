<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\Exception;

use RuntimeException;

/** Malformed OAuth authorization request mapped to RFC 6749 authorization error responses. */
class AuthorizationRequestException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function invalidRequest(string $message): self
    {
        return new self('invalid_request', $message);
    }

    public static function unsupportedResponseType(string $message): self
    {
        return new self('unsupported_response_type', $message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
