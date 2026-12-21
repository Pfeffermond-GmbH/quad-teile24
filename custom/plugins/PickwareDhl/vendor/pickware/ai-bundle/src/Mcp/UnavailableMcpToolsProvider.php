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

use Mcp\Capability\Attribute\McpTool;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ServiceProviderInterface;

class UnavailableMcpToolsProvider
{
    /**
     * @param ServiceProviderInterface<object> $toolContainer
     */
    public function __construct(
        #[Autowire(service: 'pickware_ai.mcp.tool_container')]
        private readonly ServiceProviderInterface $toolContainer,
        private readonly McpToolAvailabilityService $mcpToolAvailabilityService,
    ) {}

    /**
     * Returns the tools that would be available based on their own feature-flag requirements but are
     * blocked solely by the general mutation-tools plan limit. Read-only tools, tools disabled by
     * their own feature flags, tools reserved for the Pickware AI agent runtime and tools the current
     * caller must not call are never part of this set.
     *
     * @return list<array{name: string, title: string, description: string}>
     */
    public function getToolsBlockedByPlan(): array
    {
        if ($this->mcpToolAvailabilityService->isMutationToolsFeatureActive()) {
            return [];
        }

        $caller = $this->mcpToolAvailabilityService->getCaller();
        $unavailableTools = [];

        foreach (array_keys($this->toolContainer->getProvidedServices()) as $handlerClassName) {
            if (!class_exists($handlerClassName)) {
                continue;
            }

            $attributes = (new ReflectionClass($handlerClassName))->getAttributes(McpTool::class);
            if ($attributes === []) {
                continue;
            }

            /** @var McpTool $tool */
            $tool = $attributes[0]->newInstance();
            if ($tool->annotations?->readOnlyHint === true) {
                continue;
            }

            if (!$this->mcpToolAvailabilityService->isToolHandlerFeatureFlagEnabled($handlerClassName)) {
                continue;
            }

            if ($this->mcpToolAvailabilityService->doesToolHandlerRequirePickwareAiAgent($handlerClassName)) {
                continue;
            }

            if ($this->mcpToolAvailabilityService->isToolHandlerHiddenFromCaller($handlerClassName, $caller)) {
                continue;
            }

            if ($tool->name === null || $tool->description === null) {
                continue;
            }

            if ($this->mcpToolAvailabilityService->isToolDeniedToCaller($tool->name, $caller)) {
                continue;
            }

            $unavailableTools[] = [
                'name' => $tool->name,
                'title' => $tool->title ?? $tool->name,
                'description' => $tool->description,
            ];
        }

        usort(
            $unavailableTools,
            static fn(array $firstTool, array $secondTool): int => $firstTool['name'] <=> $secondTool['name'],
        );

        return $unavailableTools;
    }
}
