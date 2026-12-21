<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Setting;

use Pickware\AiBundle\Mcp\AbstractMarkdownGuidanceProvider;
use Pickware\AiBundle\Mcp\McpGuidanceFeatureFlags;
use Pickware\AiBundle\Mcp\McpGuidanceProvider;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;

#[McpGuidanceProvider]
#[HiddenFromPickwareAiAgent]
#[McpGuidanceFeatureFlags(allOf: [McpSettingToolsDevFeatureFlag::NAME])]
class SettingsGuidanceProvider extends AbstractMarkdownGuidanceProvider
{
    protected function getGuidanceFilePath(): string
    {
        return __DIR__ . '/Resources/settings-guidance.md';
    }
}
