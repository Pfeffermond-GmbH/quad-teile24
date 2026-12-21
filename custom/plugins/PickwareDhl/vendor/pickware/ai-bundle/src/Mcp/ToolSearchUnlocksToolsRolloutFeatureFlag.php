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

use Pickware\FeatureFlagBundle\RolloutFeatureFlag;

/**
 * Whether the tool search unlocks the MCP tools: every tool without #[McpToolNotDeferred] is marked deferred, and
 * `activate_guidance` no longer returns the tools a guidance file lists.
 */
class ToolSearchUnlocksToolsRolloutFeatureFlag extends RolloutFeatureFlag
{
    public const NAME = 'pickware-ai.rollout.tool-search-unlocks-tools';

    public function __construct()
    {
        parent::__construct(
            name: self::NAME,
            isActiveOnPremises: false,
            tags: ['pickware-ai'],
        );
    }
}
