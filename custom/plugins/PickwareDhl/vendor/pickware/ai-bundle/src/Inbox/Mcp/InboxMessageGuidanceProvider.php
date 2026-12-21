<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Mcp;

use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Mcp\AbstractMarkdownGuidanceProvider;
use Pickware\AiBundle\Mcp\McpGuidanceFeatureFlags;
use Pickware\AiBundle\Mcp\McpGuidanceProvider;
use Pickware\AiBundle\Mcp\Tool\RequiresPickwareAiAgent;

#[McpGuidanceProvider]
// Gated exactly like `send_inbox_message`, the only tool it guides: guidance for a tool the caller
// cannot see would send it looking for one that is not there.
#[RequiresPickwareAiAgent]
#[McpGuidanceFeatureFlags(allOf: [AgentsProductionFeatureFlag::NAME])]
class InboxMessageGuidanceProvider extends AbstractMarkdownGuidanceProvider
{
    protected function getGuidanceFilePath(): string
    {
        return __DIR__ . '/Resources/inbox-message-guidance.md';
    }
}
