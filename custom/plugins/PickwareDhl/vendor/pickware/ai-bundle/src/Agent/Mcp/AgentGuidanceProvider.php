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
use Pickware\AiBundle\Mcp\AbstractMarkdownGuidanceProvider;
use Pickware\AiBundle\Mcp\McpGuidanceProvider;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\FeatureFlagBundle\FeatureFlagService;

#[McpGuidanceProvider]
#[HiddenFromPickwareAiAgent]
class AgentGuidanceProvider extends AbstractMarkdownGuidanceProvider
{
    // Starts each line about email triggers, which a shop without them must not offer.
    public const EMAIL_TRIGGER_LINE_MARKER = '{{ emailTrigger }} ';

    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly AgentEmailTriggerFeatureFlagService $agentEmailTriggerFeatureFlagService,
    ) {}

    public function getInstructions(): string
    {
        return self::keepEmailTriggerLinesOnlyWhile(
            $this->agentEmailTriggerFeatureFlagService->isAgentEmailTriggerFeatureActive(),
            parent::getInstructions(),
        );
    }

    public static function keepEmailTriggerLinesOnlyWhile(bool $isEmailTriggerFeatureActive, string $instructions): string
    {
        return preg_replace(
            sprintf('~^%s(.*\\R)~m', preg_quote(self::EMAIL_TRIGGER_LINE_MARKER, '~')),
            $isEmailTriggerFeatureActive ? '$1' : '',
            $instructions,
        );
    }

    protected function getGuidanceFilePath(): string
    {
        // Without agents, the chat would otherwise answer questions about them from nothing, e.g. by claiming to be one.
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return __DIR__ . '/Resources/agent-unavailable-guidance.md';
        }

        return __DIR__ . '/Resources/agent-guidance.md';
    }
}
