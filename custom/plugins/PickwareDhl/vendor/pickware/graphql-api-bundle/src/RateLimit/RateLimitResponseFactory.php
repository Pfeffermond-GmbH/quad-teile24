<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\RateLimit;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Builds the GraphQL-shaped JSON envelopes returned for the two rate-limit
 * outcomes — {@see ThrottledException} and {@see MaxCostExceededException} —
 * and decorates every rate-limit-aware response with the
 * `X-RateLimit-*` headers and (for throttled responses) `Retry-After`.
 *
 * Centralised so the wire shape stays in one place and is unit-testable
 * without booting the full GraphQL stack.
 */
final class RateLimitResponseFactory
{
    public const HEADER_LIMIT = 'X-RateLimit-Limit';
    public const HEADER_REMAINING = 'X-RateLimit-Remaining';
    public const HEADER_RESET = 'X-RateLimit-Reset';
    public const HEADER_RETRY_AFTER = 'Retry-After';
    public const HEADER_REQUEST_ID = 'X-Pickware-Request-Id';
    public const CODE_THROTTLED = 'THROTTLED';
    public const CODE_MAX_COST_EXCEEDED = 'MAX_COST_EXCEEDED';

    /**
     * Floor for the in-body `retryAfter` value. Avoids advising clients
     * to retry instantly when sub-second budget recovery is technically
     * possible — without it, a burst of clients would all retry in the
     * same millisecond and immediately throttle each other again.
     */
    private const RETRY_AFTER_FLOOR_SECONDS = 1.0;

    /**
     * Build the response for a {@see ThrottledException}. Returns HTTP
     * 200 (per GraphQL-over-HTTP) with `Retry-After`, `X-RateLimit-*`
     * and a single `THROTTLED` error.
     */
    public function throttled(ThrottledException $exception, string $requestId): JsonResponse
    {
        $status = $exception->status;
        $retryAfter = $this->retryAfterSeconds($exception);

        $payload = [
            'errors' => [
                [
                    'message' => sprintf(
                        'Throttled. Retry in %.1fs — your requested cost (%d) exceeds currently available points (%.0f).',
                        $retryAfter,
                        $exception->requestedCost,
                        $status->currentlyAvailable,
                    ),
                    'extensions' => [
                        'code' => self::CODE_THROTTLED,
                        'retryAfter' => $retryAfter,
                    ],
                ],
            ],
            'extensions' => [
                'cost' => [
                    'requestedQueryCost' => $exception->requestedCost,
                    'throttleStatus' => $this->throttleStatusBlock($status),
                ],
            ],
        ];

        $response = new JsonResponse($payload);
        $this->applyRateLimitHeaders($response, $status);
        $response->headers->set(self::HEADER_RETRY_AFTER, (string) (int) ceil($retryAfter));
        $response->headers->set(self::HEADER_REQUEST_ID, $requestId);

        return $response;
    }

    /**
     * Build the response for a {@see MaxCostExceededException}. Returns
     * HTTP 200 with `X-RateLimit-*` headers (no `Retry-After` — the
     * query can never succeed via retries) and a single
     * `MAX_COST_EXCEEDED` error whose message explicitly tells retry
     * loops to stop.
     */
    public function maxCostExceeded(
        MaxCostExceededException $exception,
        string $requestId,
    ): JsonResponse {
        $payload = [
            'errors' => [
                [
                    'message' => sprintf(
                        'Query cost (%d) exceeds the maximum bucket size (%d). Reduce pagination — retrying will not succeed.',
                        $exception->requestedCost,
                        $exception->maximumAvailable,
                    ),
                    'extensions' => [
                        'code' => self::CODE_MAX_COST_EXCEEDED,
                    ],
                ],
            ],
        ];

        $response = new JsonResponse($payload);
        $this->applyRateLimitHeaders($response, $exception->status);
        $response->headers->set(self::HEADER_REQUEST_ID, $requestId);

        return $response;
    }

    /**
     * Decorate any other response with the standard `X-RateLimit-*`
     * headers. Used by the controller on successful executions.
     */
    public function applyRateLimitHeaders(JsonResponse $response, ThrottleStatus $status): void
    {
        $response->headers->set(self::HEADER_LIMIT, (string) $status->maximumAvailable);
        $response->headers->set(self::HEADER_REMAINING, (string) (int) floor($status->currentlyAvailable));
        $response->headers->set(self::HEADER_RESET, (string) $this->secondsUntilFull($status));
    }

    /**
     * Public so the controller can build the same `throttleStatus`
     * block when decorating successful responses, without duplicating
     * the key names.
     *
     * @return array{maximumAvailable: int, currentlyAvailable: int, restoreRate: int}
     */
    public function throttleStatusBlock(ThrottleStatus $status): array
    {
        return [
            'maximumAvailable' => $status->maximumAvailable,
            'currentlyAvailable' => (int) floor($status->currentlyAvailable),
            'restoreRate' => $status->restoreRate,
        ];
    }

    /**
     * Seconds until `currentlyAvailable >= requestedCost`. Floor of 1.0s
     * to avoid herd retries; rounded to one decimal so the message is
     * legible without exposing meaningless microsecond precision.
     */
    private function retryAfterSeconds(ThrottledException $exception): float
    {
        $status = $exception->status;
        $deficit = max(0.0, $exception->requestedCost - $status->currentlyAvailable);
        $needed = $status->restoreRate > 0 ? $deficit / $status->restoreRate : self::RETRY_AFTER_FLOOR_SECONDS;

        return round(max(self::RETRY_AFTER_FLOOR_SECONDS, $needed), 1);
    }

    /**
     * Seconds for the bucket to fully refill from the current state.
     * Surfaced via `X-RateLimit-Reset` so generic HTTP tooling sees a
     * single integer "everything will be back to full at +N seconds".
     */
    private function secondsUntilFull(ThrottleStatus $status): int
    {
        $deficit = max(0.0, $status->maximumAvailable - $status->currentlyAvailable);
        if ($status->restoreRate <= 0) {
            return 0;
        }

        return (int) ceil($deficit / $status->restoreRate);
    }
}
