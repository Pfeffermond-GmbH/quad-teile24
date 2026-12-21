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

/**
 * Route names for the MCP HTTP endpoints, shared between the route definition and listeners.
 */
final class McpRoutes
{
    public const MCP_ROUTE_NAME = 'api.action.pickware-ai.mcp';
    public const MCP_ROUTE_PATH = '/api/_action/pickware-ai/mcp';
    public const MCP_RATE_LIMITER_NAME = 'pickware_ai_mcp';
}
