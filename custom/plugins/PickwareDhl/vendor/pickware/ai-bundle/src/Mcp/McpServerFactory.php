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

use Mcp\Capability\RegistryInterface;
use Mcp\Server;
use Mcp\Server\Session\SessionStoreInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds Pickware's private MCP server. Mcp\Server\Builder is final, so the server is configured here
 * in PHP rather than through service-definition method calls. The scan dirs are injected by
 * PickwareMcpToolLocatorCompilerPass, which collects them from every Pickware-namespaced MCP capability.
 */
#[WithMonologChannel('mcp')]
class McpServerFactory
{
    public const SERVER_NAME = 'pickware-ai';
    private const WITHOUT_MODERN_ERA_METHOD = 'withoutModernEra';

    /**
     * @param string[] $scanDirs
     */
    public function __construct(
        #[Autowire(service: 'pickware_ai.mcp.registry')]
        private readonly RegistryInterface $registry,
        #[Autowire(service: 'pickware_ai.mcp.session_store')]
        private readonly SessionStoreInterface $sessionStore,
        #[Autowire(service: 'event_dispatcher')]
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(service: 'pickware_ai.mcp.discovery_cache')]
        private readonly CacheInterface $discoveryCache,
        #[Autowire(service: 'pickware_ai.mcp.tool_container')]
        private readonly ContainerInterface $toolContainer,
        private readonly ToolCallRequestHandler $toolCallRequestHandler,
        private readonly LoggerInterface $logger,
        #[Autowire('%pickware_ai.mcp.version%')]
        private readonly string $version,
        #[Autowire('%pickware_ai.mcp.scan_dirs%')]
        private readonly array $scanDirs = [],
    ) {}

    public function create(): Server
    {
        $builder = Server::builder()
            ->setServerInfo(self::SERVER_NAME, $this->version)
            ->setEventDispatcher($this->eventDispatcher)
            ->setRegistry($this->registry)
            ->setSession($this->sessionStore)
            ->setDiscovery('', $this->scanDirs, [], $this->discoveryCache)
            ->setLogger($this->logger)
            ->addRequestHandlers([$this->toolCallRequestHandler])
            ->setContainer($this->toolContainer);

        // Reflection because older supported SDKs have no such method; the modern era dispatches no
        // ResponseEvent, so DynamicInitializeSubscriber never runs and its clients would receive the
        // tools without any of the instructions (#16645).
        $builderReflection = new ReflectionClass($builder);
        if ($builderReflection->hasMethod(self::WITHOUT_MODERN_ERA_METHOD)) {
            $builderReflection->getMethod(self::WITHOUT_MODERN_ERA_METHOD)->invoke($builder);
        }

        return $builder->build();
    }
}
