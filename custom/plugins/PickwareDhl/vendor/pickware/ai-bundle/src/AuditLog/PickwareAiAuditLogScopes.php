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

use Mcp\Schema\Tool;
use Pickware\AiBundle\Attribution\PickwareAiActivity;
use Pickware\AuditLogBundle\Recording\AuditLogScope;
use Symfony\Component\HttpFoundation\Request;

class PickwareAiAuditLogScopes
{
    public const TYPE_MCP_TOOL_CALL = 'pickware_ai_mcp_tool_call';

    public static function forToolCall(Tool $tool, Request $request): AuditLogScope
    {
        return new AuditLogScope(
            type: self::TYPE_MCP_TOOL_CALL,
            action: $tool->name,
            context: [
                ...self::getCorrelationContext($request),
                ...($tool->title === null ? [] : ['toolTitle' => $tool->title]),
            ],
            traceId: AuditLogScope::findTraceId($request),
        );
    }

    public static function forApiRequest(Request $request): AuditLogScope
    {
        return AuditLogScope::forApiRequest($request, self::getCorrelationContext($request));
    }

    /**
     * @return array{agentRunId?: string, chatSessionId?: string}
     */
    private static function getCorrelationContext(Request $request): array
    {
        $activity = PickwareAiActivity::fromRequest($request);

        return array_filter(
            [
                'agentRunId' => $activity?->getAgentRunId(),
                'chatSessionId' => $activity?->getChatSessionId(),
            ],
            fn(?string $correlationId): bool => $correlationId !== null,
        );
    }
}
