<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Config\Controller;

use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Mcp\McpRoutes;
use Pickware\AiBundle\Mcp\UnavailableMcpToolsProvider;
use Pickware\OAuthBundle\OAuth\OAuthDiscoveryRedirectWarningBuilder;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class ConfigController
{
    public function __construct(
        #[Autowire(param: 'pickware_ai.app_url')]
        private readonly string $pickwareAiAppUrl,
        private readonly OAuthDiscoveryRedirectWarningBuilder $discoveryRedirectWarningBuilder,
        private readonly UnavailableMcpToolsProvider $unavailableMcpToolsProvider,
        private readonly PickwareOAuthUrls $oauthUrls,
    ) {}

    #[Route(
        path: '/api/_action/pickware-ai/chat-configuration',
        methods: ['GET'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::CHAT_PRIVILEGE]],
    )]
    public function getChatConfiguration(): JsonResponse
    {
        return new JsonResponse([
            'chatUrl' => sprintf('%s/api/chat', rtrim($this->pickwareAiAppUrl, '/')),
            'unavailableTools' => $this->unavailableMcpToolsProvider->getToolsBlockedByPlan(),
        ]);
    }

    #[Route(
        path: '/api/_action/pickware-ai/mcp-configuration',
        methods: ['GET'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::MCP_SERVER_PRIVILEGE]],
    )]
    public function getMcpConfiguration(): JsonResponse
    {
        return new JsonResponse([
            // The OAuth metadata only knows the canonical URL, so a URL under another host fails to connect.
            'mcpUrl' => $this->oauthUrls->getBaseUrl() . McpRoutes::MCP_ROUTE_PATH,
            'discoveryRedirectWarning' => $this->discoveryRedirectWarningBuilder->build(),
        ]);
    }
}
