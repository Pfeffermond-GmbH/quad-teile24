<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Controller;

use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Mcp\McpAgentResolver;
use Pickware\AiBundle\Mcp\McpRateLimitKeyResolver;
use Pickware\AiBundle\Mcp\McpRoutes;
use Pickware\AiBundle\Mcp\McpServerFeatureFlagService;
use Pickware\AiBundle\Mcp\McpServerRequestHandler;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\OAuthBundle\OAuth\OAuthAccessSubscriber;
use Shopware\Core\Framework\Api\EventListener\ErrorResponseFactory;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class McpController
{
    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly McpRateLimitKeyResolver $rateLimitKeyResolver,
        private readonly McpServerRequestHandler $mcpServerRequestHandler,
        private readonly McpAgentResolver $agentResolver,
        private readonly McpServerFeatureFlagService $mcpServerFeatureFlagService,
    ) {}

    #[Route(
        path: McpRoutes::MCP_ROUTE_PATH,
        name: McpRoutes::MCP_ROUTE_NAME,
        defaults: [
            '_acl' => [PickwareAiFeaturePermissionsProvider::MCP_SERVER_PRIVILEGE],
            OAuthAccessSubscriber::MCP_ROUTE => true,
        ],
        condition: "service('pickware_ai.mcp_server_feature_flag_service').isMcpServerEnabled()",
    )]
    public function handle(Request $request): Response
    {
        if ($this->mcpServerFeatureFlagService->isOAuthAccessDisabledFor($this->agentResolver->getOAuthAccess())) {
            throw new AccessDeniedHttpException('OAuth access to the MCP server is disabled.');
        }

        try {
            $this->rateLimiter->ensureAccepted(
                McpRoutes::MCP_RATE_LIMITER_NAME,
                $this->rateLimitKeyResolver->resolve($request),
            );
        } catch (RateLimitExceededException $exception) {
            $response = (new ErrorResponseFactory())->getResponseFromException($exception);
            $response->headers->set('Retry-After', (string) max(1, $exception->getWaitTime()));

            return $response;
        }

        if ($this->agentResolver->isAgentClaimRejected($request)) {
            return (new JsonApiError([
                'title' => 'Agent does not match the credentials',
                'detail' => sprintf(
                    'The request names an agent in the "%s" header that its credentials do not act for.',
                    McpAgentResolver::AGENT_ID_HEADER,
                ),
            ]))->toJsonApiErrorResponse(Response::HTTP_FORBIDDEN);
        }

        return $this->mcpServerRequestHandler->handle($request);
    }
}
