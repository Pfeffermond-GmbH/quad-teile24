<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class OAuthJsonResponse
{
    /**
     * RFC 7591 §3.2 mandates `Cache-Control: no-store` and `Pragma: no-cache` on registration responses
     * so intermediaries and clients never cache credentials or other sensitive material.
     */
    private const NO_STORE_HEADERS = [
        'Cache-Control' => 'no-store',
        'Pragma' => 'no-cache',
    ];

    /**
     * Builds an RFC 7591-compliant error response.
     *
     * @param string $errorCode OAuth 2.0 error code (e.g. 'invalid_client_metadata', 'temporarily_unavailable')
     * @param string $description Human-readable error description
     * @param int $statusCode HTTP status code for the response
     * @param array<string, string|int> $additionalHeaders Optional extra response headers
     */
    public static function error(
        string $errorCode,
        string $description,
        int $statusCode = Response::HTTP_BAD_REQUEST,
        array $additionalHeaders = [],
    ): JsonResponse {
        return new JsonResponse(
            [
                'error' => $errorCode,
                'error_description' => $description,
            ],
            $statusCode,
            self::NO_STORE_HEADERS + $additionalHeaders,
        );
    }

    /**
     * Builds a 429 (rate-limited) error response with Retry-After header.
     *
     * @param int $retryAfterSeconds When the client should retry (in seconds)
     */
    public static function rateLimited(int $retryAfterSeconds): JsonResponse
    {
        return self::error(
            'temporarily_unavailable',
            'Too many registration requests. Please retry later.',
            Response::HTTP_TOO_MANY_REQUESTS,
            ['Retry-After' => $retryAfterSeconds],
        );
    }

    public static function featureUnavailable(): JsonResponse
    {
        return self::error(
            'temporarily_unavailable',
            'OAuth is not available.',
            Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }

    /**
     * Builds an RFC 7591-compliant success response.
     *
     * Caller provides the response body and this method adds cache-control headers.
     *
     * @param array<string, mixed> $data Response payload
     * @param int $statusCode HTTP status code (default 201 for registration responses)
     */
    public static function success(array $data, int $statusCode = Response::HTTP_CREATED): JsonResponse
    {
        return new JsonResponse($data, $statusCode, self::NO_STORE_HEADERS);
    }
}
