<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\PrivateKeyJwt;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use Pickware\OAuthBundle\OAuth\PickwareOAuthClientRepository;
use Psr\Http\Message\ServerRequestInterface;

trait PrivateKeyJwtGrantClientValidationTrait
{
    private PickwareOAuthClientRepository $pickwareClientRepository;
    private PrivateKeyJwtClientAuthenticator $privateKeyJwtClientAuthenticator;

    protected function configurePrivateKeyJwtClientValidation(
        PickwareOAuthClientRepository $clientRepository,
        PrivateKeyJwtClientAuthenticator $clientAuthenticator,
    ): void {
        $this->pickwareClientRepository = $clientRepository;
        $this->privateKeyJwtClientAuthenticator = $clientAuthenticator;
    }

    /** @throws OAuthServerException */
    protected function validateClient(ServerRequestInterface $request): ClientEntityInterface
    {
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];
        $clientId = $body['client_id'] ?? null;
        $clientAssertion = $body['client_assertion'] ?? null;
        if ($clientId !== null && !is_string($clientId)) {
            throw OAuthServerException::invalidRequest('client_id');
        }
        if ($clientAssertion !== null && !is_string($clientAssertion)) {
            throw OAuthServerException::invalidRequest('client_assertion');
        }
        if ($clientId === null && $clientAssertion !== null) {
            $clientId = $this->privateKeyJwtClientAuthenticator->extractUnverifiedIssuer($clientAssertion);
        }
        if ($clientId === null) {
            throw OAuthServerException::invalidRequest('client_id');
        }

        $client = $this->pickwareClientRepository->loadExistingClient($clientId);
        if (!$client?->usesPrivateKeyJwt()) {
            return parent::validateClient($request);
        }

        $leagueClient = $this->getClientEntityOrFail($clientId, $request);
        $this->privateKeyJwtClientAuthenticator->authenticate($client, $request);

        return $leagueClient;
    }
}
