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

use DateInterval;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use League\OAuth2\Server\RequestEvent;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\OAuth\PickwareOAuthClientRepository;
use Psr\Http\Message\ServerRequestInterface;

class PickwareAuthCodeGrant extends AuthCodeGrant
{
    use PrivateKeyJwtGrantClientValidationTrait;

    public function __construct(
        AuthCodeRepositoryInterface $authCodeRepository,
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        DateInterval $authCodeTTL,
        PickwareOAuthClientRepository $clientRepository,
        PrivateKeyJwtClientAuthenticator $clientAuthenticator,
        private readonly ClientMetadataValidator $clientMetadataValidator,
    ) {
        parent::__construct($authCodeRepository, $refreshTokenRepository, $authCodeTTL);
        $this->configurePrivateKeyJwtClientValidation($clientRepository, $clientAuthenticator);
    }

    // League's own validator treats only the IP literals as loopback; both endpoints must share the bundle's matcher.
    protected function validateRedirectUri(
        string $redirectUri,
        ClientEntityInterface $client,
        ServerRequestInterface $request,
    ): void {
        /** @var list<string> $registeredRedirectUris */
        $registeredRedirectUris = (array) $client->getRedirectUri();
        if (!$this->clientMetadataValidator->isRegisteredRedirectUri($redirectUri, $registeredRedirectUris)) {
            $this->getEmitter()->emit(new RequestEvent(RequestEvent::CLIENT_AUTHENTICATION_FAILED, $request));

            throw OAuthServerException::invalidClient($request);
        }
    }
}
