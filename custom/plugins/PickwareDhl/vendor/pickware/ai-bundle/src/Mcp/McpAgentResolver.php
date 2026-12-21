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

use Pickware\AiBundle\Agent\AgentIntegrationResolver;
use Pickware\OAuthBundle\OAuth\OAuthAccessSubscriber;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Wire contract with pickware-ai: the header carries the plain id of the agent, e.g. 0190a4b4c5d67e8f9a0b1c2d3e4f5a6b.
 *
 * The header alone is not authentication: any caller holding the MCP server privilege can set it. An agent calling
 * with an integration of its own is identified by that integration. The header is only believed from the shared agent
 * runtime integration, and only for the agents that call with it: the Pickware agent and agents not given an
 * integration of their own yet. Any other caller may name an agent to be offered what an agent is offered, but is
 * never identified as it.
 *
 * Wire contract with the eval runner of pickware-ai: on a shop that sets PICKWARE_AI_EVAL_AGENT_ID_HEADER_ENABLED, an
 * admin user acts for the agent it names in the eval agent id header, whether or not that agent exists. Never set it
 * on a shop with real agents or users other than its developers.
 */
class McpAgentResolver
{
    public const AGENT_ID_HEADER = 'X-Pickware-Ai-Agent-Id';
    public const EVAL_AGENT_ID_HEADER = 'X-Pickware-Ai-Eval-Agent-Id';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly AgentIntegrationResolver $agentIntegrationResolver,
        #[Autowire(env: 'bool:default::PICKWARE_AI_EVAL_AGENT_ID_HEADER_ENABLED')]
        private readonly bool $evalAgentIdHeaderEnabled = false,
    ) {}

    public function getAgent(): ?McpAgentInfo
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return null;
        }

        $agentId = $this->findEvalAgentId($request) ?? $this->resolveAgentId($request);

        return $agentId === null ? null : new McpAgentInfo($agentId);
    }

    public function getOAuthAccess(): ?McpOAuthAccess
    {
        $request = $this->requestStack->getMainRequest();
        if (!$request?->attributes->has(OAuthAccessSubscriber::CLIENT_ID)) {
            return null;
        }

        return $request->attributes->get(OAuthAccessSubscriber::READ_ONLY) === false ? McpOAuthAccess::ReadWrite : McpOAuthAccess::ReadOnly;
    }

    /**
     * Unlike getAgent(), this also believes the header from a caller that is no agent credential.
     */
    public function getCaller(): McpCaller
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return new McpCaller(isAgentCaller: false, actsForAgent: false);
        }

        $oauthAccess = $this->getOAuthAccess();
        if ($this->findEvalAgentId($request) !== null) {
            return new McpCaller(isAgentCaller: true, actsForAgent: true, oauthAccess: $oauthAccess);
        }

        $claimedAgentId = $this->findClaimedAgentId($request);
        $integrationId = $this->findCallingIntegrationId($request);
        if ($integrationId !== null && $this->agentIntegrationResolver->isSharedAgentRuntimeIntegration($integrationId)) {
            return new McpCaller(isAgentCaller: true, actsForAgent: $claimedAgentId !== null, oauthAccess: $oauthAccess);
        }
        if ($integrationId !== null && $this->agentIntegrationResolver->findAgentIdOfIntegration($integrationId) !== null) {
            return new McpCaller(isAgentCaller: true, actsForAgent: true, oauthAccess: $oauthAccess);
        }

        // No integration identifies such a caller as an agent, so getAgent() finds none to act for.
        return new McpCaller(isAgentCaller: $claimedAgentId !== null, actsForAgent: false, oauthAccess: $oauthAccess);
    }

    public function isAgentClaimRejected(Request $request): bool
    {
        $claimedAgentId = $this->findClaimedAgentId($request);
        $integrationId = $this->findCallingIntegrationId($request);
        if ($claimedAgentId === null || $integrationId === null) {
            return false;
        }

        $agentIdOfIntegration = $this->agentIntegrationResolver->findAgentIdOfIntegration($integrationId);
        if ($agentIdOfIntegration === null) {
            return false;
        }

        if (!$this->agentIntegrationResolver->isSharedAgentRuntimeIntegration($integrationId)) {
            return $claimedAgentId !== $agentIdOfIntegration;
        }

        return $claimedAgentId !== $this->agentIntegrationResolver->resolveAgentIdOfCaller($integrationId, $claimedAgentId);
    }

    private function resolveAgentId(Request $request): ?string
    {
        $integrationId = $this->findCallingIntegrationId($request);
        if ($integrationId === null) {
            return null;
        }

        return $this->agentIntegrationResolver->resolveAgentIdOfCaller($integrationId, $this->findClaimedAgentId($request));
    }

    private function findEvalAgentId(Request $request): ?string
    {
        if (!$this->evalAgentIdHeaderEnabled) {
            return null;
        }

        $agentId = $request->headers->get(self::EVAL_AGENT_ID_HEADER);
        if ($agentId === null || !Uuid::isValid($agentId)) {
            return null;
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        $source = $context instanceof Context ? $context->getSource() : null;
        if (!$source instanceof AdminApiSource || $source->getUserId() === null || !$source->isAdmin()) {
            return null;
        }

        return $agentId;
    }

    private function findClaimedAgentId(Request $request): ?string
    {
        $agentId = $request->headers->get(self::AGENT_ID_HEADER);

        return $agentId !== null && Uuid::isValid($agentId) ? $agentId : null;
    }

    private function findCallingIntegrationId(Request $request): ?string
    {
        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!$context instanceof Context) {
            return null;
        }

        $source = $context->getSource();
        if (!$source instanceof AdminApiSource) {
            return null;
        }

        return $source->getIntegrationId();
    }
}
