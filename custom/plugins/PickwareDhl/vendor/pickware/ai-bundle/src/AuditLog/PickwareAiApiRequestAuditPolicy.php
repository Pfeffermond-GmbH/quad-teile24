<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AuditLog;

use Pickware\AiBundle\Attribution\PickwareAiAttributionType;
use Pickware\AiBundle\Mcp\McpRoutes;
use Pickware\AuditLogBundle\Attribution\Attribution;
use Pickware\AuditLogBundle\Recording\ApiRequestAuditPolicy;
use Pickware\AuditLogBundle\Recording\AuditLogScope;
use Symfony\Component\HttpFoundation\Request;

/**
 * Audits every admin API request an AI took part in: made by a Pickware AI agent, or through any via such as the
 * Pickware AI Chat or a connected AI application.
 */
class PickwareAiApiRequestAuditPolicy implements ApiRequestAuditPolicy
{
    public function getAuditLogScope(Request $request, Attribution $attribution): ?AuditLogScope
    {
        // Tool calls on the Pickware MCP server are recorded per tool call.
        if ($request->attributes->get('_route') === McpRoutes::MCP_ROUTE_NAME) {
            return null;
        }
        if ($attribution->getActor()->getType() !== PickwareAiAttributionType::AGENT && $attribution->getVia() === null) {
            return null;
        }

        return PickwareAiAuditLogScopes::forApiRequest($request);
    }
}
