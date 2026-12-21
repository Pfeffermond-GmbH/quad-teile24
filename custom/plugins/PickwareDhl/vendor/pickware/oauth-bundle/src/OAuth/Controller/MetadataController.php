<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\Controller;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\FeatureFlag\PickwareOAuthProdFeatureFlag;
use Pickware\OAuthBundle\OAuth\OAuthConfiguration;
use Pickware\OAuthBundle\OAuth\PickwareOAuthScopeRepository;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['pickware-oauth-well-known'], 'auth_required' => false])]
class MetadataController
{
    public const METADATA_ROUTE_PATH = '/.well-known/oauth-authorization-server/pickware-oauth';
    public const PROTECTED_RESOURCE_METADATA_ROUTE_PATH = '/.well-known/oauth-protected-resource';

    public function __construct(
        private readonly PickwareOAuthScopeRepository $scopeRepository,
        private readonly PickwareOAuthUrls $urls,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    #[Route(
        path: self::METADATA_ROUTE_PATH,
        name: 'pickware-oauth.metadata',
        methods: ['GET'],
    )]
    public function metadata(): JsonResponse
    {
        return new JsonResponse($this->createAuthorizationServerMetadata());
    }

    #[Route(
        path: self::PROTECTED_RESOURCE_METADATA_ROUTE_PATH,
        name: 'pickware-oauth.protected-resource-metadata',
        methods: ['GET'],
    )]
    public function protectedResourceMetadata(): JsonResponse
    {
        return new JsonResponse([
            'resource' => $this->urls->getResourceServerIdentifier(),
            'authorization_servers' => [$this->urls->getIssuerUrl()],
            'scopes_supported' => $this->scopeRepository->getRecognizedScopes(),
        ]);
    }

    /** @return array<string, mixed> */
    private function createAuthorizationServerMetadata(): array
    {
        $metadata = [
            'issuer' => $this->urls->getIssuerUrl(),
            'authorization_endpoint' => $this->urls->getAuthorizationUrl(),
            'token_endpoint' => $this->urls->getTokenUrl(),
            'revocation_endpoint' => $this->urls->getRevocationUrl(),
            'response_types_supported' => OAuthConfiguration::RESPONSE_TYPES_SUPPORTED,
            'grant_types_supported' => OAuthConfiguration::GRANT_TYPES_SUPPORTED,
            'code_challenge_methods_supported' => OAuthConfiguration::CODE_CHALLENGE_METHODS_SUPPORTED,
            'token_endpoint_auth_methods_supported' => OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHODS_SUPPORTED,
            'token_endpoint_auth_signing_alg_values_supported' => OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_VALUES_SUPPORTED,
            'scopes_supported' => $this->scopeRepository->getRecognizedScopes(),
        ];

        if ($this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            $metadata['registration_endpoint'] = $this->urls->getRegistrationUrl();
            $metadata['client_id_metadata_document_supported'] = true;
        }

        return $metadata;
    }
}
