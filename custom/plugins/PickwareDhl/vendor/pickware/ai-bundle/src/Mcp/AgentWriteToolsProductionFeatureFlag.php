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

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;

/**
 * Whether Pickware AI agents may use the MCP tools that change the shop. Together with AgentWriteToolsDevFeatureFlag it
 * alone decides for an agent caller, so that agents can be allowed to write independently of the chat and the external
 * MCP clients, which McpMutationToolsProductionFeatureFlag controls.
 */
class AgentWriteToolsProductionFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-ai.prod.agent-write-tools';

    public function __construct()
    {
        parent::__construct(
            name: self::NAME,
            isActiveOnPremises: false,
            tags: [
                'pickware-ai',
                'writing-agents',
            ],
        );
    }
}
