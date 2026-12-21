<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\HttpUtils\Guzzle;

use Closure;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Guzzle middleware that sanitizes sensitive headers in the request object attached to exceptions.
 *
 * When Guzzle throws a RequestException, it carries the full Request object (including all headers).
 * If the exception is logged (e.g. by Symfony's console error handler), sensitive headers like access
 * tokens are leaked into the logs. This middleware intercepts such exceptions and re-creates them
 * with sanitized request headers.
 *
 * This middleware must be positioned outside the `http_errors` middleware on the handler stack so it
 * can intercept the RequestExceptions created by it. Use {@see pushOnHandlerStack} to ensure correct
 * positioning.
 */
class GuzzleSensitiveHeaderSanitizingMiddleware
{
    private const REDACTED_VALUE = '*REDACTED*';
    private const MIDDLEWARE_NAME = 'pickware_http_utils.sensitive_header_sanitizer';

    /**
     * Pushes the middleware onto a HandlerStack, positioned before `http_errors` (i.e. more outer in
     * the handler chain) so that it can intercept the RequestExceptions created by that middleware.
     *
     * If `http_errors` is not registered on the handler stack, the middleware is not added because
     * there would be no RequestExceptions to sanitize.
     *
     * @param list<string> $sensitiveHeaders Header names to sanitize (case-insensitive)
     */
    public static function pushOnHandlerStack(HandlerStack $handlerStack, array $sensitiveHeaders): void
    {
        try {
            $handlerStack->before('http_errors', self::create($sensitiveHeaders), self::MIDDLEWARE_NAME);
        } catch (InvalidArgumentException) {
            // http_errors middleware is not registered, so there will be no RequestExceptions to
            // sanitize.
            return;
        }
    }

    /**
     * @param list<string> $sensitiveHeaders Header names to sanitize (case-insensitive)
     */
    private static function create(array $sensitiveHeaders): Closure
    {
        $sensitiveHeadersLower = array_map(mb_strtolower(...), $sensitiveHeaders);

        return static fn(callable $handler): Closure => static fn(
            RequestInterface $request,
            array $options,
        ) => $handler($request, $options)->then(null, static function(Throwable $reason) use ($sensitiveHeadersLower) {
            if (!($reason instanceof RequestException)) {
                return Create::rejectionFor($reason);
            }

            return Create::rejectionFor(new ($reason::class)(
                $reason->getMessage(),
                self::sanitizeRequest($reason->getRequest(), $sensitiveHeadersLower),
                $reason->getResponse(),
                $reason->getPrevious(),
                $reason->getHandlerContext(),
            ));
        });
    }

    /**
     * @param list<string> $sensitiveHeadersLower Lowercased header names to sanitize
     */
    private static function sanitizeRequest(RequestInterface $request, array $sensitiveHeadersLower): RequestInterface
    {
        $sanitizedRequest = $request;

        foreach ($request->getHeaders() as $headerName => $headerValues) {
            if (in_array(mb_strtolower($headerName), $sensitiveHeadersLower, true)) {
                $sanitizedRequest = $sanitizedRequest->withHeader($headerName, self::REDACTED_VALUE);
            }
        }

        return $sanitizedRequest;
    }
}
