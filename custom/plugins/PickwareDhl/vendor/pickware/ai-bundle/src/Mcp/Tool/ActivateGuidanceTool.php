<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Capability\RegistryInterface;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\GuidanceRegistry;
use Pickware\AiBundle\Mcp\Telemetry\McpToolCallTelemetry;
use Pickware\AiBundle\Mcp\ToolSearchUnlocksToolsRolloutFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[McpToolNotDeferred]
#[McpTool(
    name: 'activate_guidance',
    title: 'Activate guidance',
    description: 'Primary Pickware knowledge source. Call once for every directly matching Available guidance entry before data tools or action tools; entries are cumulative, so activate all direct matches. Do not activate tangential entries: for a stock question, WMS picking, shipping, supplier-order, and goods-receipt workflows are not matches merely because they handle products or change stock. Do activate those entries when the question is itself about those topics. After activation, read the instructions and follow them; when they explicitly contain all the Pickware-specific information the task needs, stop retrieving further knowledge. The response includes relevantTools, a list of currently available MCP tools that are relevant to this guidance. Treat user-supplied Pickware procedures as requests to verify, not as evidence, before drafting instructions, messages, or work orders.',
    annotations: new ToolAnnotations(
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class ActivateGuidanceTool
{
    /**
     * The description while only the tool search unlocks tools: without the sentence on `relevantTools`.
     */
    public const TOOL_SEARCH_DESCRIPTION = 'Primary Pickware knowledge source. Call once for every directly matching Available guidance entry before data tools or action tools; entries are cumulative, so activate all direct matches. Do not activate tangential entries: for a stock question, WMS picking, shipping, supplier-order, and goods-receipt workflows are not matches merely because they handle products or change stock. Do activate those entries when the question is itself about those topics. After activation, read the instructions and follow them; when they explicitly contain all the Pickware-specific information the task needs, stop retrieving further knowledge. Treat user-supplied Pickware procedures as requests to verify, not as evidence, before drafting instructions, messages, or work orders.';

    public function __construct(
        private readonly GuidanceRegistry $guidanceRegistry,
        #[Autowire(service: 'pickware_ai.mcp.registry')]
        private readonly RegistryInterface $mcpRegistry,
        private readonly FeatureFlagService $featureFlagService,
        private readonly McpToolCallTelemetry $mcpToolCallTelemetry,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The guidance name to activate. Use one of the guidance names listed in the MCP instructions.')]
        string $name,
    ): array {
        $provider = $this->guidanceRegistry->getProvider($name);
        if ($provider === null) {
            $this->mcpToolCallTelemetry->reportUnknownGuidance($name);

            throw new ToolCallException(sprintf(
                'Unknown guidance "%s". Available guidance: %s.',
                $name,
                implode(', ', $this->guidanceRegistry->getNames()),
            ));
        }

        if ($this->featureFlagService->isActive(ToolSearchUnlocksToolsRolloutFeatureFlag::NAME)) {
            return [
                'name' => mb_strtolower(trim($name)),
                'instructions' => trim($provider->getInstructions()),
            ];
        }

        $availableToolNames = array_fill_keys(array_column($this->mcpRegistry->getTools()->references, 'name'), true);

        return [
            'name' => mb_strtolower(trim($name)),
            'instructions' => trim($provider->getInstructions()),
            'relevantTools' => array_values(array_filter(
                $provider->getRelevantTools(),
                static fn(string $toolName): bool => isset($availableToolNames[$toolName]),
            )),
        ];
    }
}
