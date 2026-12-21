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

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Advertises the OAuth protected-resource metadata URL on 401 responses from the MCP endpoint.
 *
 * Implements the `WWW-Authenticate: Bearer … resource_metadata="…"` discovery hint from
 * RFC 9728 §5.1 so external MCP clients can locate the authorization server without prior
 * knowledge of the shop's OAuth configuration. The header is only set on the MCP route; other
 * 401 responses are left untouched so unrelated admin endpoints retain their own auth handling.
 *
 * Per RFC 9728 §5.1 the `resource_metadata` parameter is appended to the existing Bearer
 * challenge instead of replacing it, preserving Shopware's own `error`/`error_description`/
 * `realm` parameters that downstream clients rely on to distinguish missing tokens from
 * expired/invalid ones (RFC 6750 §3.1).
 *
 * A request that presented a Bearer credential which was rejected additionally gets
 * `error="invalid_token"` (RFC 6750 §3.1), while a request without any credential gets none,
 * as the RFC demands.
 */
#[AsEventListener(event: 'kernel.response')]
class McpOAuthDiscoverySubscriber
{
    private const RESOURCE_METADATA_PARAM = 'resource_metadata';
    private const INVALID_TOKEN_PARAM = 'error="invalid_token"';

    public function __construct(
        private readonly PickwareOAuthUrls $oauthUrls,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    public function __invoke(ResponseEvent $event): void
    {
        if (!$this->featureFlagService->isActive(McpOAuthAccessProductionFeatureFlag::NAME)) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        if ($response->getStatusCode() !== Response::HTTP_UNAUTHORIZED) {
            return;
        }

        if ($request->attributes->get('_route') !== McpRoutes::MCP_ROUTE_NAME) {
            return;
        }

        $this->addChallengeParameters($request, $response);
    }

    private function addChallengeParameters(Request $request, Response $response): void
    {
        $resourceMetadataParam = sprintf(
            '%s="%s"',
            self::RESOURCE_METADATA_PARAM,
            $this->oauthUrls->getProtectedResourceMetadataUrl(),
        );
        $existing = $response->headers->get('WWW-Authenticate');
        $presentedBearerCredential = preg_match('/^Bearer\\s+\\S/i', (string) $request->headers->get('Authorization')) === 1;

        if ($existing === null || $existing === '') {
            $parameters = $presentedBearerCredential ? [self::INVALID_TOKEN_PARAM] : [];
            $parameters[] = $resourceMetadataParam;
            $response->headers->set('WWW-Authenticate', 'Bearer ' . implode(', ', $parameters));
        } elseif (preg_match('/^Bearer\\b/i', $existing) === 1) {
            if (preg_match('/\\bresource_metadata\\s*=\\s*(?:"[^"]*"|[^,]+)/i', $existing) === 1) {
                $response->headers->set(
                    'WWW-Authenticate',
                    preg_replace(
                        '/\\bresource_metadata\\s*=\\s*(?:"[^"]*"|[^,]+)/i',
                        $resourceMetadataParam,
                        $existing,
                        1,
                    ) ?? $existing,
                );
            } else {
                $hasError = preg_match('/\\berror\\s*=/i', $existing) === 1;
                $errorSuffix = $presentedBearerCredential && !$hasError ? ', ' . self::INVALID_TOKEN_PARAM : '';
                $response->headers->set('WWW-Authenticate', $existing . $errorSuffix . ', ' . $resourceMetadataParam);
            }
        } else {
            // Prepend Bearer challenges as per RFC 7235 §4.1.
            $response->headers->set('WWW-Authenticate', 'Bearer ' . $resourceMetadataParam . ', ' . $existing);
        }
    }
}
