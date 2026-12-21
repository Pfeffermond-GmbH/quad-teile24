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

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Header;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RequestOptions;
use JsonException;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Http\Message\ResponseInterface;

class RemoteJsonDocumentFetcher
{
    private const REQUIRED_CONTENT_TYPE = 'application/json';

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RemoteDocumentSsrfGuard $ssrfGuard,
        private readonly RemoteDocumentHostResolver $hostResolver,
    ) {}

    public function fetch(string $url, RemoteJsonDocumentFetchOptions $options): RemoteJsonDocument
    {
        $components = $this->ssrfGuard->validateUrl($url, $options->maxUrlLength, $options->documentLabel);
        $resolvedIps = $this->hostResolver->resolve($components['host']);
        $this->ssrfGuard->assertResolvedAddressesArePublic($resolvedIps, $components['host']);

        $response = $this->performRequest($url, $components, $resolvedIps, $options);
        $status = $response->getStatusCode();
        if ($status !== 200) {
            throw RemoteDocumentException::unexpectedHttpStatus($options->documentLabel, $url, $status);
        }

        $contentType = mb_strtolower(strtok($response->getHeaderLine('Content-Type'), ';') ?: '');
        if (!$this->isJsonContentType($contentType)) {
            throw RemoteDocumentException::invalidDocument(sprintf(
                '%s URL \'%s\' returned Content-Type \'%s\' (expected JSON).',
                $options->documentLabel,
                $url,
                $contentType,
            ));
        }

        $body = $this->readBodyCapped($response, $options);
        try {
            $payload = Json::decodeToArray($body);
        } catch (JsonException $exception) {
            throw RemoteDocumentException::invalidDocument(sprintf(
                '%s URL \'%s\' did not return valid JSON: %s',
                $options->documentLabel,
                $url,
                $exception->getMessage(),
            ), $exception);
        }
        if (!is_array($payload)) {
            throw RemoteDocumentException::invalidDocument(sprintf(
                '%s URL \'%s\' did not return a JSON object.',
                $options->documentLabel,
                $url,
            ));
        }

        return new RemoteJsonDocument(
            url: $url,
            payload: $payload,
            bodyHash: hash('sha256', $body),
            ttlSeconds: $this->resolveTtl($response, $options),
        );
    }

    /**
     * @param array{host: string, port: int, path: string} $components
     * @param list<string> $resolvedIps
     */
    private function performRequest(
        string $url,
        array $components,
        array $resolvedIps,
        RemoteJsonDocumentFetchOptions $options,
    ): ResponseInterface {
        $resolveDirective = sprintf(
            '%s:%d:%s',
            $components['host'],
            $components['port'],
            implode(',', $resolvedIps),
        );

        try {
            return $this->httpClient->request('GET', $url, [
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::TIMEOUT => $options->fetchTimeoutSeconds,
                RequestOptions::CONNECT_TIMEOUT => $options->fetchTimeoutSeconds,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::STREAM => true,
                RequestOptions::VERIFY => !$this->ssrfGuard->isInsecureTestHost($components['host']),
                RequestOptions::HEADERS => [
                    'Accept' => self::REQUIRED_CONTENT_TYPE,
                    'User-Agent' => $options->userAgent,
                ],
                'curl' => [
                    CURLOPT_RESOLVE => [$resolveDirective],
                ],
            ]);
        } catch (GuzzleException $exception) {
            throw RemoteDocumentException::fetchFailed(sprintf(
                '%s URL \'%s\' could not be fetched: %s',
                $options->documentLabel,
                $url,
                $exception->getMessage(),
            ), $exception);
        }
    }

    private function readBodyCapped(ResponseInterface $response, RemoteJsonDocumentFetchOptions $options): string
    {
        $body = Utils::copyToString($response->getBody(), $options->maxResponseBodyBytes + 1);

        // phpcs:ignore Generic.PHP.ForbiddenFunctions.FoundWithAlternative -- counting bytes against the size cap is intended
        if (strlen($body) > $options->maxResponseBodyBytes) {
            throw RemoteDocumentException::invalidDocument(sprintf(
                '%s response body exceeded the %d-byte limit.',
                $options->documentLabel,
                $options->maxResponseBodyBytes,
            ));
        }

        return $body;
    }

    private function isJsonContentType(string $contentType): bool
    {
        return $contentType === self::REQUIRED_CONTENT_TYPE
            || (str_starts_with($contentType, 'application/') && str_ends_with($contentType, '+json'));
    }

    private function resolveTtl(ResponseInterface $response, RemoteJsonDocumentFetchOptions $options): int
    {
        $ttl = $options->defaultCacheTtlSeconds;
        $hasCacheControlMaxAge = false;

        foreach (Header::splitList($response->getHeader('Cache-Control')) as $cacheControlDirective) {
            [$name, $value] = array_pad(explode('=', $cacheControlDirective, 2), 2, null);
            $name = mb_strtolower(trim($name));
            $value = $value === null ? null : trim($value, "\"' \n\t\r");

            if ($name === 'no-store' || $name === 'no-cache') {
                return 0;
            }

            if ($name === 'max-age' && $value !== null && ctype_digit($value)) {
                $ttl = (int)$value;
                if ($ttl === 0) {
                    return 0;
                }
                $hasCacheControlMaxAge = true;
            }
        }

        if (!$hasCacheControlMaxAge) {
            $expires = $response->getHeaderLine('Expires');
            if ($expires !== '') {
                $expiresAt = strtotime($expires);
                if ($expiresAt !== false) {
                    $ttl = $expiresAt - time();
                    if ($ttl <= 0) {
                        return 0;
                    }
                }
            }
        }

        return max(
            $options->minCacheTtlSeconds,
            min($ttl, $options->maxCacheTtlSeconds),
        );
    }
}
