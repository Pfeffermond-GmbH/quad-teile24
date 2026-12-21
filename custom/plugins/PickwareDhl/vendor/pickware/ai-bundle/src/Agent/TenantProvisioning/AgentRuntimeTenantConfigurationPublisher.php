<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\TenantProvisioning;

use Pickware\AiBundle\Agent\AgentRuntimeCredentials;
use Pickware\AiBundle\Agent\AgentRuntimeShopIdentityProvider;
use Pickware\AiBundle\Agent\AgentsHttpClient;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AgentRuntimeTenantConfigurationPublisher
{
    private const REQUEST_METHOD = 'PUT';
    public const REQUEST_TIMEOUT_IN_SECONDS = 30;

    public function __construct(
        private readonly AgentsHttpClient $agentsHttpClient,
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
        private readonly FeatureFlagService $featureFlagService,
        private readonly string $internalAppUrl,
    ) {}

    public function publish(string $shopUrl, AgentRuntimeCredentials $credentials, ?string $previousSigningSecret = null): void
    {
        // Guarded here and not only at the caller, so an unguarded caller cannot publish the shop's credentials while the feature is switched off.
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw new AgentRuntimeTenantNotProvisionedException('The custom agents feature is not active in this shop.');
        }

        if (!$this->identityProvider->hasUsableSigningSecret()) {
            throw new RuntimeException(
                'Publishing the agent runtime configuration requires an HMAC signing secret with at least 32 characters.',
            );
        }

        $url = sprintf('%s/api/tenants', rtrim($this->internalAppUrl, '/'));
        $requestBody = Json::stringify([
            'shopAdminApiBaseUrl' => $shopUrl,
            'hmacSigningSecret' => $this->identityProvider->getSigningSecret(),
            'integrationClientId' => $credentials->accessKey,
            'integrationClientSecret' => $credentials->secretAccessKey,
            // Proves a move to another address to the agents platform, which refuses it otherwise.
            ...($previousSigningSecret === null ? [] : ['previousHmacSigningSecret' => $previousSigningSecret]),
        ]);
        $response = $this->agentsHttpClient->sendUnsignedRequest(
            self::REQUEST_METHOD,
            $url,
            $requestBody,
            self::REQUEST_TIMEOUT_IN_SECONDS,
        );

        $statusCode = $response->getStatusCode();
        if ($statusCode === Response::HTTP_TOO_MANY_REQUESTS) {
            throw new AgentRuntimeTenantNotProvisionedException(
                'The Pickware AI agents worker is rate limiting this shop\'s provisioning.',
            );
        }

        if ($statusCode < Response::HTTP_OK || $statusCode >= Response::HTTP_MULTIPLE_CHOICES) {
            // Thrown so the message is retried: the shop already rotated the credentials, so an unpublished configuration leaves the runtime with a dead secret.
            throw new RuntimeException(sprintf(
                'Publishing the agent runtime configuration failed with status code %d.',
                $statusCode,
            ));
        }

        $decodedResponse = $this->decodeResponse($response);
        $this->storeResolvedTenantId($decodedResponse);
    }

    /**
     * @return array<mixed>
     */
    private function decodeResponse(ResponseInterface $response): array
    {
        try {
            $decodedResponse = Json::decodeToArray((string) $response->getBody());
        } catch (Throwable $e) {
            // A provisioning exception rather than a plain failure, so the caller reports its retry hint instead of surfacing a bare error.
            throw new AgentRuntimeTenantNotProvisionedException(
                'The Pickware AI agents worker answered with a body that is not a JSON object.',
                0,
                $e,
            );
        }

        if (!is_array($decodedResponse)) {
            throw new AgentRuntimeTenantNotProvisionedException(
                'The Pickware AI agents worker answered with a body that is not a JSON object.',
            );
        }

        return $decodedResponse;
    }

    /** @param array<mixed> $decodedResponse */
    private function storeResolvedTenantId(array $decodedResponse): void
    {
        $tenantId = $decodedResponse['tenantId'] ?? null;
        if (!is_string($tenantId) || $tenantId === '') {
            // Without the id the shop can never address its tenant, and retrying is what resolves a transient answer.
            throw new AgentRuntimeTenantNotProvisionedException(
                'The Pickware AI agents worker answered without the tenant id.',
            );
        }

        $this->identityProvider->storeShopId($tenantId);
    }
}
