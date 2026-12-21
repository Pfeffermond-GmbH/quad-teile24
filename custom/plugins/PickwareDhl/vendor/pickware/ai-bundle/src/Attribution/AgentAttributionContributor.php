<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Attribution;

use Pickware\AiBundle\Agent\AgentIntegrationResolver;
use Pickware\AiBundle\Mcp\McpAgentResolver;
use Pickware\AuditLogBundle\Attribution\Actor;
use Pickware\AuditLogBundle\Attribution\Attribution;
use Pickware\AuditLogBundle\Attribution\AttributionContributor;
use Pickware\AuditLogBundle\Attribution\Via;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Request;

class AgentAttributionContributor implements AttributionContributor
{
    public function __construct(
        private readonly AgentIntegrationResolver $agentIntegrationResolver,
    ) {}

    public function contribute(Attribution $attribution, Request $request, Context $context): Attribution
    {
        $claimedAgentId = $request->headers->get(McpAgentResolver::AGENT_ID_HEADER);
        if ($claimedAgentId !== null && !Uuid::isValid($claimedAgentId)) {
            $claimedAgentId = null;
        }

        // The header is unauthenticated: it only names the actor where the calling integration may call for that agent.
        $actor = $attribution->getActor();
        if ($actor->getType() === Actor::TYPE_INTEGRATION && $actor->getId() !== null) {
            $agentId = $this->agentIntegrationResolver->resolveAgentIdOfCaller($actor->getId(), $claimedAgentId);
            if ($agentId !== null) {
                return $attribution->withActor(new Actor(PickwareAiAttributionType::AGENT, $agentId));
            }
        }

        if ($claimedAgentId === null) {
            return $attribution;
        }

        return $attribution->withVia(new Via(PickwareAiAttributionType::AGENT, $claimedAgentId));
    }
}
