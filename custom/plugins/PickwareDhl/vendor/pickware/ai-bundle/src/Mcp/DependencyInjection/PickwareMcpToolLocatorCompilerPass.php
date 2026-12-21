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

use Pickware\AiBundle\Mcp\McpServerFactory;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Configures Pickware's private MCP server (`McpServerFactory`) so it discovers and exposes
 * every MCP capability (tool/prompt/resource/resourceTemplate) shipped by a Pickware-namespaced bundle.
 *
 * For every service tagged `mcp.tool` (etc.) whose class lives under the `Pickware\` namespace, this pass
 *
 * 1. registers a reference in `pickware_ai.mcp.tool_container` so the SDK's `ReferenceHandler` can
 *    instantiate the handler by FQCN;
 * 2. adds the file's containing directory to the factory's scan_dirs so the SDK's `Discoverer` picks
 *    up the `#[McpTool]` / `#[McpPrompt]` / `#[McpResource]` / `#[McpResourceTemplate]` attribute;
 * 3. drops the SDK tag again, so Shopware's own MCP server cannot claim the capability and serve it
 *    without the Pickware feature flags and ACL privileges (hence the pass priority in PickwareAiBundle).
 *
 * Shopware Core and any other non-Pickware MCP-tagged services are excluded so they cannot leak into
 * Pickware's endpoint. Scan dirs are passed as absolute paths because Pickware bundles are typically
 * symlinked from outside the Shopware project's kernel.project_dir, so a project-dir-relative path
 * would not resolve to the real bundle source.
 */
class PickwareMcpToolLocatorCompilerPass implements CompilerPassInterface
{
    private const PICKWARE_NAMESPACE_PREFIX = 'Pickware\\';
    private const MCP_SERVER_FACTORY_SERVICE_ID = McpServerFactory::class;
    private const TOOL_CONTAINER_SERVICE_ID = 'pickware_ai.mcp.tool_container';
    private const SCAN_DIRS_PARAMETER = 'pickware_ai.mcp.scan_dirs';
    private const MCP_CAPABILITY_TAGS = [
        'mcp.tool',
        'mcp.prompt',
        'mcp.resource',
        'mcp.resource_template',
    ];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::MCP_SERVER_FACTORY_SERVICE_ID)) {
            return;
        }

        $serviceReferences = [];
        $scanDirs = [];

        foreach (self::MCP_CAPABILITY_TAGS as $tag) {
            foreach (array_keys($container->findTaggedServiceIds($tag)) as $serviceId) {
                if (!$container->hasDefinition($serviceId)) {
                    continue;
                }
                $definition = $container->getDefinition($serviceId);
                $class = $definition->getClass() ?? (string) $serviceId;
                if (!str_starts_with($class, self::PICKWARE_NAMESPACE_PREFIX)) {
                    continue;
                }

                $serviceReferences[$class] = new Reference($serviceId);

                $scanDir = $this->resolveScanDir($class);
                if ($scanDir !== null && !in_array($scanDir, $scanDirs, true)) {
                    $scanDirs[] = $scanDir;
                }

                $definition->clearTag($tag);
            }
        }

        sort($scanDirs);

        $locatorReference = ServiceLocatorTagPass::register($container, $serviceReferences);
        $container->setAlias(self::TOOL_CONTAINER_SERVICE_ID, (string) $locatorReference)->setPublic(false);

        $container->setParameter(self::SCAN_DIRS_PARAMETER, $scanDirs);
    }

    private function resolveScanDir(string $class): ?string
    {
        if (!class_exists($class)) {
            return null;
        }

        $filePath = (new ReflectionClass($class))->getFileName();
        if ($filePath === false || $filePath === '') {
            return null;
        }

        return dirname($filePath);
    }
}
