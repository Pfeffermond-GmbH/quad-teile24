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

use Pickware\OAuthBundle\Client\ClientMetadataValidationException;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\RemoteDocument\RemoteDocumentException;
use Pickware\OAuthBundle\RemoteDocument\RemoteJsonDocumentFetcher;
use Pickware\OAuthBundle\RemoteDocument\RemoteJsonDocumentFetchOptions;

class CimdMetadataFetcher
{
    public function __construct(
        private readonly RemoteJsonDocumentFetcher $remoteJsonDocumentFetcher,
        private readonly ClientMetadataValidator $clientMetadataValidator,
    ) {}

    public function fetch(string $url): CimdMetadataDocument
    {
        try {
            $document = $this->remoteJsonDocumentFetcher->fetch($url, self::fetchOptions());
        } catch (RemoteDocumentException $exception) {
            throw new CimdException($exception->getMessage(), $exception->kind, $exception, $exception->httpStatus);
        }

        try {
            $metadata = $this->clientMetadataValidator->validateAndNormalizeCimdDocument(
                $document->payload,
                $url,
            );
        } catch (ClientMetadataValidationException $exception) {
            throw CimdException::invalidDocument($exception->getMessage(), $exception);
        }

        return new CimdMetadataDocument(
            url: $url,
            metadata: $metadata,
            bodyHash: $document->bodyHash,
            ttlSeconds: $document->ttlSeconds,
        );
    }

    private static function fetchOptions(): RemoteJsonDocumentFetchOptions
    {
        return new RemoteJsonDocumentFetchOptions(
            documentLabel: 'CIMD',
            userAgent: 'Pickware-OAuth-CIMD/1.0',
            maxUrlLength: CimdConfiguration::MAX_CLIENT_ID_URL_LENGTH,
            maxResponseBodyBytes: CimdConfiguration::MAX_RESPONSE_BODY_BYTES,
            fetchTimeoutSeconds: CimdConfiguration::FETCH_TIMEOUT_SECONDS,
            defaultCacheTtlSeconds: CimdConfiguration::DEFAULT_CACHE_TTL_SECONDS,
            minCacheTtlSeconds: CimdConfiguration::MIN_CACHE_TTL_SECONDS,
            maxCacheTtlSeconds: CimdConfiguration::MAX_CACHE_TTL_SECONDS,
        );
    }
}
