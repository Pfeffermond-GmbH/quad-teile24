<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\DependencyInjection;

use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class McpSessionCacheCompilerPass implements CompilerPassInterface
{
    private const DEFAULT_MCP_SESSION_CACHE_SERVICE_ID = 'pickware_ai.mcp.session_cache';
    private const DEBUG_MCP_SESSION_CACHE_POOL_SERVICE_ID = 'pickware_ai.mcp.session_cache_pool';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::DEFAULT_MCP_SESSION_CACHE_SERVICE_ID) || !$container->getParameter('kernel.debug')) {
            return;
        }

        $mcpSessionCacheDefinition = $container->getDefinition(self::DEFAULT_MCP_SESSION_CACHE_SERVICE_ID);
        if ($mcpSessionCacheDefinition->getClass() !== Psr16Cache::class) {
            return;
        }

        $arguments = $mcpSessionCacheDefinition->getArguments();
        if (!isset($arguments[0]) || !$arguments[0] instanceof Reference || (string) $arguments[0] !== 'cache.app') {
            return;
        }

        $container->setDefinition(
            self::DEBUG_MCP_SESSION_CACHE_POOL_SERVICE_ID,
            (new ChildDefinition('cache.adapter.filesystem'))
                ->replaceArgument(0, 'pickware_ai_mcp_sessions')
                ->replaceArgument(1, 0)
                ->replaceArgument(2, '%kernel.cache_dir%/pools/mcp-sessions'),
        );

        $mcpSessionCacheDefinition->replaceArgument(0, new Reference(self::DEBUG_MCP_SESSION_CACHE_POOL_SERVICE_ID));
    }
}
