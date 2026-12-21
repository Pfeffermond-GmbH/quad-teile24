<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Controller;

use JsonException;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\Client\ClientMetadataValidationException;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\ClientService;
use Pickware\OAuthBundle\FeatureFlag\PickwareOAuthProdFeatureFlag;
use Pickware\OAuthBundle\OAuth\OAuthJsonResponse;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\Annotation\UnvalidatedRequestAccess;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Implements OAuth 2.0 Dynamic Client Registration (RFC 7591).
 *
 * Allows MCP-compatible AI clients (e.g. Claude Code/Desktop) to self-register without a shop
 * operator manually creating a client. Parses JSON, validates metadata, assembles the RFC 7591
 * response, and emits the mandated error responses.
 */
#[AsController]
#[Route(defaults: ['_routeScope' => ['api'], 'auth_required' => false])]
class RegisterController
{
    public const ROUTE_PATH = '/api/_action/pickware-oauth/register';

    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly ClientMetadataValidator $clientMetadataValidator,
        private readonly ClientService $clientService,
        private readonly FeatureFlagService $featureFlagService,
        #[Autowire('%env(bool:default:defaults_bool_true:PICKWARE_OAUTH_RATE_LIMITING_ENABLED)%')]
        private readonly bool $isRateLimitingEnabled,
    ) {}

    #[UnvalidatedRequestAccess(
        reason: 'OAuth dynamic client registration (RFC 7591) answers invalid metadata with its own error format: the '
            . 'endpoint is rate limited per client IP and ClientMetadataValidator::validateAndNormalize() checks the '
            . 'decoded metadata against an allow-list of redirect URIs, grant types, auth methods and scopes.',
    )]
    #[Route(
        path: self::ROUTE_PATH,
        name: 'pickware-oauth.register',
        methods: ['POST'],
    )]
    public function register(Request $request): JsonResponse
    {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return OAuthJsonResponse::featureUnavailable();
        }

        // The endpoint is unauthenticated and creates DB rows on demand. Throttle by client IP via
        // Shopware's RateLimiter to bound DB bloat / DoS exposure. The "oauth" rate-limiter is
        // operator-configurable in `shopware.api.rate_limiter` and is cross-server-capable through
        // whatever cache pool the operator wires up (DBAL/Memcached/etc.). Behind a CDN/reverse
        // proxy `getClientIp()` returns whatever the proxy reports, so this is only as accurate as
        // the operator's `framework.trusted_proxies` configuration.
        //
        // Skip the rate limiter when `PICKWARE_OAUTH_RATE_LIMITING_ENABLED=0`: used for acceptance
        // tests that register many DCR clients back-to-back and would otherwise exhaust the bucket
        // within a single test file, producing 429s that are noise rather than coverage.
        if ($this->isRateLimitingEnabled) {
            try {
                $this->rateLimiter->ensureAccepted(
                    RateLimiter::OAUTH,
                    'pickware-oauth-register-' . ($request->getClientIp() ?? 'unknown'),
                );
            } catch (RateLimitExceededException $exception) {
                return OAuthJsonResponse::rateLimited(max(1, $exception->getWaitTime()));
            }
        }

        // Decode the body manually so we can return an RFC 7591 invalid_client_metadata error on malformed JSON
        // instead of letting the framework return a generic 500/400 response.
        try {
            $payload = Json::decodeToArray($request->getContent());
        } catch (JsonException) {
            return OAuthJsonResponse::error('invalid_client_metadata', 'Request body must be valid JSON.');
        }
        if (!is_array($payload)) {
            return OAuthJsonResponse::error('invalid_client_metadata', 'Request body must be a JSON object.');
        }

        // Validate and normalize metadata via the shared validator.
        try {
            $metadata = $this->clientMetadataValidator->validateAndNormalize($payload);
        } catch (ClientMetadataValidationException $exception) {
            return OAuthJsonResponse::error($exception->errorCode, $exception->getMessage());
        }

        $created = $this->clientService->createClient(
            $metadata,
            context: Context::createDefaultContext(),
            registrationType: ClientRegistrationType::DynamicClientRegistration,
        );

        // Assemble the final RFC 7591 §3.2.1 response by echoing the validated metadata and
        // appending the generated credentials and issue/expiry timestamps.
        $responseData = $metadata->toResponseArray();
        $responseData['client_id'] = $created['clientId'];
        $responseData['client_id_issued_at'] = time();

        if ($created['clientSecret'] !== null) {
            $responseData['client_secret'] = $created['clientSecret'];
            // RFC 7591 §3.2.1 requires `client_secret_expires_at` whenever a `client_secret` is
            // issued; `0` is the spec-defined sentinel for "never expires", which matches our
            // server-side behaviour (secrets are only rotated explicitly via the admin UI).
            $responseData['client_secret_expires_at'] = 0;
        }

        return OAuthJsonResponse::success($responseData);
    }
}
