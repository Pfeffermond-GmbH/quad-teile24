<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Mcp\Server;
use Mcp\Server\Builder;
use Mcp\Server\Transport\StreamableHttpTransport;
use Pickware\LockingBundle\Lock\LockHandler;
use Pickware\LockingBundle\Lock\LockHandlerFactory;
use Pickware\LockingBundle\Lock\StaticLockIdProvider;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use ReflectionParameter;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bridges Pickware's private MCP server to Symfony's HTTP request/response stack.
 */
class SymfonyMcpServerRequestHandler implements McpServerRequestHandler
{
    private const DEFAULT_ALLOWED_MCP_HOSTS = [
        'localhost',
        '127.0.0.1',
        '[::1]',
    ];
    private const DNS_REBINDING_PROTECTION_MIDDLEWARE_CLASS = 'Mcp\\Server\\Transport\\Http\\Middleware\\DnsRebindingProtectionMiddleware';
    private const SESSION_LOCK_MAX_LOCK_ACQUIRE_WAIT_IN_SECONDS = 120;
    private const SESSION_LOCK_MAX_RETRIES = 1200;
    private const SESSION_LOCK_MAX_TIME_TO_LIVE_IN_SECONDS = 300;
    private const SESSION_LOCK_SLEEP_TIME_PER_LOCK_ACQUIRE_IN_SECONDS = 0.1;

    private readonly LockHandler $sessionLockHandler;

    /** @var list<string> */
    private readonly array $allowedMcpHosts;

    /** @var list<string> */
    private readonly array $allowedMcpOrigins;

    public function __construct(
        LockHandlerFactory $lockHandlerFactory,
        #[Autowire(service: 'pickware_ai.mcp.server')]
        private readonly Server $server,
        #[Autowire(service: 'pickware_ai.mcp.psr_http_factory')]
        private readonly HttpMessageFactoryInterface $httpMessageFactory,
        #[Autowire(service: 'pickware_ai.mcp.http_foundation_factory')]
        private readonly HttpFoundationFactoryInterface $httpFoundationFactory,
        #[Autowire(service: 'pickware_ai.mcp.psr17_factory')]
        private readonly ResponseFactoryInterface $responseFactory,
        #[Autowire(service: 'pickware_ai.mcp.psr17_factory')]
        private readonly StreamFactoryInterface $streamFactory,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'APP_URL')]
        string $appUrl,
    ) {
        $this->sessionLockHandler = $lockHandlerFactory->createLockHandler(
            sleepTimePerLockAcquireInSeconds: self::SESSION_LOCK_SLEEP_TIME_PER_LOCK_ACQUIRE_IN_SECONDS,
            lockMaxTimeToLiveInSeconds: self::SESSION_LOCK_MAX_TIME_TO_LIVE_IN_SECONDS,
            lockMaxLockAcquireWaitInSeconds: self::SESSION_LOCK_MAX_LOCK_ACQUIRE_WAIT_IN_SECONDS,
            lockMaxRetries: self::SESSION_LOCK_MAX_RETRIES,
        );
        $appUrlHost = $this->getHostFromUrl($appUrl, 'APP_URL');
        $this->allowedMcpHosts = array_values(array_unique(array_filter([
            ...self::DEFAULT_ALLOWED_MCP_HOSTS,
            $appUrlHost,
        ])));
        $this->allowedMcpOrigins = $appUrlHost === null ? [] : [self::getOriginFromUrl($appUrl)];
    }

    public function handle(Request $request): Response
    {
        $sessionId = $request->headers->get('Mcp-Session-Id');
        $sessionId = $sessionId === null ? null : mb_strtolower(trim($sessionId));
        if (!$sessionId || self::mcpSdkKeepsConcurrentResponsesOfASessionApart()) {
            return $this->handleWithoutSessionLock($request);
        }

        return $this->sessionLockHandler->lockPessimistically(
            new StaticLockIdProvider(sprintf('pickware-ai-mcp-session-%s', hash('sha256', $sessionId))),
            fn(): Response => $this->handleWithoutSessionLock($request),
        );
    }

    protected function handleWithoutSessionLock(Request $request): Response
    {
        $psrResponse = $this->server->run($this->createTransport($this->httpMessageFactory->createRequest($request)));
        $streamed = mb_strtolower($psrResponse->getHeaderLine('Content-Type')) === 'text/event-stream';

        return $this->httpFoundationFactory->createResponse($psrResponse, $streamed);
    }

    private function createTransport(ServerRequestInterface $request): StreamableHttpTransport
    {
        $middleware = $this->createTransportMiddleware();
        $constructorParameterNames = self::getStreamableHttpTransportConstructorParameterNames();
        $constructorArguments = [
            $request,
            $this->responseFactory,
            $this->streamFactory,
        ];

        if (in_array('corsHeaders', $constructorParameterNames, true)) {
            $constructorArguments[] = [];
        }

        if (in_array('logger', $constructorParameterNames, true)) {
            $constructorArguments[] = $this->logger;
        }

        if ($middleware !== null && in_array('middleware', $constructorParameterNames, true)) {
            $constructorArguments[] = $middleware;
        }

        /** @var StreamableHttpTransport $transport */
        $transport = (new ReflectionClass(StreamableHttpTransport::class))->newInstanceArgs($constructorArguments);

        return $transport;
    }

    /**
     * @return list<MiddlewareInterface>|null
     */
    private function createTransportMiddleware(): ?array
    {
        $dnsRebindingProtectionMiddlewareClass = self::getDnsRebindingProtectionMiddlewareClass();
        $streamableHttpTransportReflection = new ReflectionClass(StreamableHttpTransport::class);
        if (
            !$streamableHttpTransportReflection->hasMethod('defaultMiddleware')
            || !class_exists($dnsRebindingProtectionMiddlewareClass)
            || !is_subclass_of($dnsRebindingProtectionMiddlewareClass, MiddlewareInterface::class)
        ) {
            return null;
        }

        /** @var list<MiddlewareInterface> $defaultMiddleware */
        $defaultMiddleware = $streamableHttpTransportReflection->getMethod('defaultMiddleware')->invoke(null);

        return array_map(
            function(MiddlewareInterface $middleware) use ($dnsRebindingProtectionMiddlewareClass): MiddlewareInterface {
                if (!$middleware instanceof $dnsRebindingProtectionMiddlewareClass) {
                    return $middleware;
                }

                return self::createDnsRebindingProtectionMiddleware($dnsRebindingProtectionMiddlewareClass, [
                    'allowedHosts' => $this->allowedMcpHosts,
                    // Same-origin requests pass anyway, but behind a TLS-terminating proxy the request URI differs from APP_URL.
                    'allowedOrigins' => $this->allowedMcpOrigins,
                    'responseFactory' => $this->responseFactory,
                    'streamFactory' => $this->streamFactory,
                ]);
            },
            $defaultMiddleware,
        );
    }

    /**
     * By name, because SDK 0.9 inserted `allowedOrigins` as the second constructor parameter.
     *
     * @param class-string<MiddlewareInterface> $middlewareClass
     * @param array<string, mixed> $argumentsByName
     */
    private static function createDnsRebindingProtectionMiddleware(string $middlewareClass, array $argumentsByName): MiddlewareInterface
    {
        $constructor = (new ReflectionClass($middlewareClass))->getConstructor();
        $parameterNames = $constructor === null ? [] : array_map(
            fn(ReflectionParameter $parameter): string => $parameter->getName(),
            $constructor->getParameters(),
        );

        return new $middlewareClass(...array_intersect_key($argumentsByName, array_flip($parameterNames)));
    }

    private static function getOriginFromUrl(string $url): string
    {
        $port = parse_url($url, PHP_URL_PORT);

        return mb_strtolower(sprintf(
            '%s://%s%s',
            parse_url($url, PHP_URL_SCHEME),
            parse_url($url, PHP_URL_HOST),
            is_int($port) ? ':' . $port : '',
        ));
    }

    /**
     * Before 0.9, concurrent requests of one session overwrote each other's queued responses
     * (modelcontextprotocol/php-sdk#275). 0.9 fixed that and added `Builder::setSessionLock()` with it.
     */
    private static function mcpSdkKeepsConcurrentResponsesOfASessionApart(): bool
    {
        return (new ReflectionClass(Builder::class))->hasMethod('setSessionLock');
    }

    private static function getDnsRebindingProtectionMiddlewareClass(): string
    {
        return self::DNS_REBINDING_PROTECTION_MIDDLEWARE_CLASS;
    }

    /**
     * @return list<string>
     */
    private static function getStreamableHttpTransportConstructorParameterNames(): array
    {
        $constructor = (new ReflectionClass(StreamableHttpTransport::class))->getConstructor();
        if (!$constructor) {
            return [];
        }

        return array_map(
            fn(ReflectionParameter $parameter): string => $parameter->getName(),
            $constructor->getParameters(),
        );
    }

    private function getHostFromUrl(string $url, string $configurationName): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            $this->logger->warning(sprintf(
                '%s is not an absolute URL with scheme and host, so its host is not added to the MCP allowed hosts.',
                $configurationName,
            ));

            return null;
        }

        return mb_strtolower($host);
    }
}
