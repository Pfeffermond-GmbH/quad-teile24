<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\PrivateKeyJwt;

use Pickware\OAuthBundle\RemoteDocument\RemoteDocumentException;
use Pickware\OAuthBundle\RemoteDocument\RemoteJsonDocumentFetcher;
use Pickware\OAuthBundle\RemoteDocument\RemoteJsonDocumentFetchOptions;

class JwksFetcher
{
    public function __construct(
        private readonly RemoteJsonDocumentFetcher $remoteJsonDocumentFetcher,
    ) {}

    public function fetch(string $url): JwksDocument
    {
        $document = $this->remoteJsonDocumentFetcher->fetch($url, self::fetchOptions());
        $keys = $document->payload['keys'] ?? null;
        if (!is_array($keys) || !array_is_list($keys)) {
            throw RemoteDocumentException::invalidDocument(sprintf('JWKS URL "%s" must return a JSON object with a keys array.', $url));
        }

        foreach ($keys as $key) {
            if (!is_array($key) || $key === [] || array_is_list($key)) {
                throw RemoteDocumentException::invalidDocument(sprintf('JWKS URL "%s" contains an invalid key entry.', $url));
            }
        }

        /** @var array{keys: list<array<string, mixed>>} $payload */
        $payload = $document->payload;

        return new JwksDocument(
            url: $url,
            payload: $payload,
            bodyHash: $document->bodyHash,
            ttlSeconds: $document->ttlSeconds,
        );
    }

    private static function fetchOptions(): RemoteJsonDocumentFetchOptions
    {
        return new RemoteJsonDocumentFetchOptions(
            documentLabel: 'JWKS',
            userAgent: 'Pickware-OAuth-JWKS/1.0',
            maxUrlLength: 2048,
            maxResponseBodyBytes: 32 * 1024,
            fetchTimeoutSeconds: 5,
            defaultCacheTtlSeconds: 60 * 60,
            minCacheTtlSeconds: 5 * 60,
            maxCacheTtlSeconds: 24 * 60 * 60,
        );
    }
}
