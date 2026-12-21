<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\RemoteDocument;

use RuntimeException;
use Throwable;

/**
 * Thrown when a remote OAuth JSON document cannot be fetched, validated, or trusted.
 *
 * The coarse `kind` lets callers decide between "the URL is wrong / not trusted" (4xx) and
 * "we hit a transient network problem" (retry vs. fail-closed). Detailed strings stay in
 * `message` for logging.
 */
class RemoteDocumentException extends RuntimeException
{
    public const KIND_UNTRUSTED_URL = 'untrusted_url';
    public const KIND_FETCH_FAILED = 'fetch_failed';
    public const KIND_INVALID_DOCUMENT = 'invalid_document';

    public function __construct(
        string $message,
        public readonly string $kind,
        ?Throwable $previous = null,
        public readonly ?int $httpStatus = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function untrustedUrl(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_UNTRUSTED_URL, $previous);
    }

    public static function fetchFailed(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_FETCH_FAILED, $previous);
    }

    public static function unexpectedHttpStatus(string $documentLabel, string $url, int $httpStatus): self
    {
        return new self(
            sprintf('%s URL \'%s\' responded with HTTP %d.', $documentLabel, $url, $httpStatus),
            self::KIND_FETCH_FAILED,
            httpStatus: $httpStatus,
        );
    }

    public static function invalidDocument(string $message, ?Throwable $previous = null): self
    {
        return new self($message, self::KIND_INVALID_DOCUMENT, $previous);
    }
}
