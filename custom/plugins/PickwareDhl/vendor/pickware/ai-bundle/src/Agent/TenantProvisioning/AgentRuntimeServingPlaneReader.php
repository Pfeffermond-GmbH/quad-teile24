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

use GuzzleHttp\Exception\GuzzleException;
use Pickware\AiBundle\Agent\AgentRuntimeShopIdentityProvider;
use Pickware\AiBundle\Agent\AgentsHttpClient;
use Pickware\AiBundle\Agent\AgentsRequestSigningException;
use Symfony\Component\HttpFoundation\Response;

class AgentRuntimeServingPlaneReader
{
    private const REQUEST_METHOD = 'GET';
    private const REQUEST_TIMEOUT_IN_SECONDS = 15;

    public function __construct(
        private readonly AgentsHttpClient $agentsHttpClient,
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
        private readonly string $internalAppUrl,
    ) {}

    public function read(): bool
    {
        $url = sprintf(
            '%s/api/tenants/%s',
            rtrim($this->internalAppUrl, '/'),
            rawurlencode($this->identityProvider->getShopId()),
        );

        try {
            $response = $this->agentsHttpClient->sendSignedRequest(
                self::REQUEST_METHOD,
                $url,
                '',
                self::REQUEST_TIMEOUT_IN_SECONDS,
            );
        } catch (AgentsRequestSigningException $signingFailure) {
            throw new AgentRuntimeTenantNotProvisionedException(
                'This shop has no signing secret to ask the Pickware AI agents platform with.',
                0,
                $signingFailure,
            );
        } catch (GuzzleException) {
            return false;
        }

        return $response->getStatusCode() === Response::HTTP_OK;
    }
}
