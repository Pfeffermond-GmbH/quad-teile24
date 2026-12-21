<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Mcp;

use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\EmailTrigger\AgentEmailTriggerFeatureFlagService;
use Pickware\AiBundle\AgentEvent\AgentEventCatalog;
use Pickware\AiBundle\AgentEvent\SubscribableAgentEvent;
use Pickware\AiBundle\Mcp\AbstractMarkdownGuidanceProvider;
use Pickware\AiBundle\Mcp\AgentWriteToolsDevFeatureFlag;
use Pickware\AiBundle\Mcp\AgentWriteToolsProductionFeatureFlag;
use Pickware\AiBundle\Mcp\McpGuidanceFeatureFlags;
use Pickware\AiBundle\Mcp\McpGuidanceProvider;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\FeatureFlagBundle\FeatureFlagService;

#[McpGuidanceProvider]
#[McpGuidanceFeatureFlags(allOf: [AgentsProductionFeatureFlag::NAME])]
#[HiddenFromPickwareAiAgent]
class AgentDefinitionGuidanceProvider extends AbstractMarkdownGuidanceProvider
{
    public const SHOP_EVENTS_PLACEHOLDER = '{{ shopEvents }}';

    // Start the lines that hold only while agents may not, or only while they may, change the shop.
    public const READ_ONLY_AGENTS_LINE_MARKER = '{{ readOnlyAgents }} ';
    public const WRITING_AGENTS_LINE_MARKER = '{{ writingAgents }} ';

    public function __construct(
        private readonly AgentEventCatalog $agentEventCatalog,
        private readonly AgentEmailTriggerFeatureFlagService $agentEmailTriggerFeatureFlagService,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    // Which events a shop reports depends on the bundles installed in it, and whether it offers email triggers and lets
    // agents change the shop on their feature flags, so none of it can be written into the file.
    public function getInstructions(): string
    {
        $instructions = AgentGuidanceProvider::keepEmailTriggerLinesOnlyWhile(
            $this->agentEmailTriggerFeatureFlagService->isAgentEmailTriggerFeatureActive(),
            parent::getInstructions(),
        );
        $mayAgentsChangeTheShop = $this->featureFlagService->areAllActive([
            AgentWriteToolsDevFeatureFlag::NAME,
            AgentWriteToolsProductionFeatureFlag::NAME,
        ]);
        $instructions = self::keepMarkedLinesOnlyWhile(self::READ_ONLY_AGENTS_LINE_MARKER, !$mayAgentsChangeTheShop, $instructions);
        $instructions = self::keepMarkedLinesOnlyWhile(self::WRITING_AGENTS_LINE_MARKER, $mayAgentsChangeTheShop, $instructions);

        $shopEvents = array_map(
            static fn(SubscribableAgentEvent $event): string => sprintf(
                '  - `%s` — %s',
                $event->eventType,
                $event->description,
            ),
            $this->agentEventCatalog->subscribableEvents(),
        );

        return str_replace(
            self::SHOP_EVENTS_PLACEHOLDER,
            $shopEvents === [] ? '  - None: this shop reports no events.' : implode(PHP_EOL, $shopEvents),
            $instructions,
        );
    }

    private static function keepMarkedLinesOnlyWhile(string $lineMarker, bool $isKept, string $instructions): string
    {
        return preg_replace(
            sprintf('~^%s(.*\\R)~m', preg_quote($lineMarker, '~')),
            $isKept ? '$1' : '',
            $instructions,
        );
    }

    protected function getGuidanceFilePath(): string
    {
        return __DIR__ . '/Resources/agent-definition-guidance.md';
    }
}
