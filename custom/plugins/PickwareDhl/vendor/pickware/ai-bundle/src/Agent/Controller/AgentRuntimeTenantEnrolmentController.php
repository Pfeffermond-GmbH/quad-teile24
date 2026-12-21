<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Controller;

use Pickware\AiBundle\Agent\AgentRuntimeIntegrationProvisioner;
use Pickware\AiBundle\Agent\AgentRuntimeShopIdentityProvider;
use Pickware\AiBundle\Agent\AgentsRequestSigner;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Regex;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class AgentRuntimeTenantEnrolmentController
{
    // Wire contract with the pickware-ai-app worker (pickware/pickware-ai), which names itself so in its confirmation.
    private const WORKER_TECHNICAL_NAME = 'pickware-ai';

    public function __construct(
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
    ) {}

    /**
     * Called by the Pickware AI worker while it accepts a tenant configuration, with an access token it obtained from
     * the integration credentials the configuration carries. Every integration and access key of the shop can obtain a
     * token, so the route confirms only the agent runtime integration, and only for the signing secret the shop
     * publishes. It has no ACL: it reveals nothing beyond whether the caller already holds both.
     */
    #[Route(
        path: '/api/_action/pickware-ai/confirm-tenant-enrolment',
        name: 'api.action.pickware-ai.confirm-tenant-enrolment',
        methods: ['POST'],
    )]
    public function confirmTenantEnrolment(
        #[JsonParameter(validations: [new Regex('/^[a-z0-9-]{1,64}$/')])]
        string $workerTechnicalName,
        #[JsonParameter(validations: [new Regex('/^[0-9a-f]{64}$/')])]
        string $signingSecretDigest,
        Context $context,
    ): Response {
        $source = $context->getSource();
        $integrationId = $source instanceof AdminApiSource ? $source->getIntegrationId() : null;
        $signingSecret = $this->identityProvider->getSigningSecret();
        if (
            $workerTechnicalName !== self::WORKER_TECHNICAL_NAME
            || $integrationId !== Uuid::fromBytesToHex(AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN)
            || mb_strlen($signingSecret) < AgentsRequestSigner::MINIMUM_HMAC_SECRET_LENGTH
            || !hash_equals(hash('sha256', $signingSecret), $signingSecretDigest)
        ) {
            return new Response(status: Response::HTTP_FORBIDDEN);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
