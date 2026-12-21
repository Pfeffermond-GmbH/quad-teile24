<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Rest;

use Closure;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ConnectExceptionHandlingMiddleware
{
    public function __construct(private readonly Closure $connectExceptionHandler) {}

    public function __invoke(callable $handler): Closure
    {
        return fn(RequestInterface $request, array $options) => $handler($request, $options)->then(
            null,
            $this->onFailure(),
        );
    }

    protected function onFailure(): Closure
    {
        return function(mixed $reason) {
            if ($reason instanceof ConnectException) {
                return Create::rejectionFor(($this->connectExceptionHandler)($reason));
            }
            // Guzzle raises a ConnectException only for some cURL errors; a connection reset while reading the response
            // (cURL error 56) arrives as a RequestException without an HTTP error response.
            if (
                $reason instanceof RequestException
                && !$reason instanceof BadResponseException
                && isset($reason->getHandlerContext()['errno'])
            ) {
                return Create::rejectionFor(($this->connectExceptionHandler)(new ConnectException(
                    $reason->getMessage(),
                    $reason->getRequest(),
                    $reason,
                    $reason->getHandlerContext(),
                )));
            }

            return Create::rejectionFor($reason);
        };
    }
}
