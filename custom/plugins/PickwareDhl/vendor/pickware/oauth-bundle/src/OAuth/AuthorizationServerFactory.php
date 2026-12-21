<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use DateInterval;
use Doctrine\DBAL\Connection;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use Pickware\DalBundle\RetryableTransaction;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\OAuth\PrivateKeyJwt\PickwareAuthCodeGrant;
use Pickware\OAuthBundle\OAuth\PrivateKeyJwt\PickwareRefreshTokenGrant;
use Pickware\OAuthBundle\OAuth\PrivateKeyJwt\PrivateKeyJwtClientAuthenticator;

class AuthorizationServerFactory
{
    public const REFRESH_TOKEN_TTL = 'P90D';

    public function __construct(
        private readonly PickwareOAuthClientRepository $clientRepository,
        private readonly PickwareOAuthAccessTokenRepository $accessTokenRepository,
        private readonly PickwareOAuthScopeRepository $scopeRepository,
        private readonly PickwareOAuthAuthCodeRepository $authCodeRepository,
        private readonly PickwareOAuthRefreshTokenRepository $refreshTokenRepository,
        private readonly CryptKey $privateKey,
        private readonly string $encryptionKey,
        private readonly PrivateKeyJwtClientAuthenticator $privateKeyJwtClientAuthenticator,
        private readonly ClientMetadataValidator $clientMetadataValidator,
        private readonly Connection $connection,
        private readonly RetryableTransaction $retryableTransaction,
    ) {}

    public function create(): AuthorizationServer
    {
        $server = new AuthorizationServer(
            $this->clientRepository,
            $this->accessTokenRepository,
            $this->scopeRepository,
            $this->privateKey,
            $this->encryptionKey,
        );

        // Access tokens are stateless JWTs that cannot be revoked early. Keep the TTL short to
        // limit the window in which a leaked or post-revocation token remains usable.
        $accessTokenTTL = new DateInterval('PT5M');

        $authCodeGrant = new PickwareAuthCodeGrant(
            $this->authCodeRepository,
            $this->refreshTokenRepository,
            new DateInterval('PT10M'),
            $this->clientRepository,
            $this->privateKeyJwtClientAuthenticator,
            $this->clientMetadataValidator,
        );
        $authCodeGrant->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        // Rotation is on by default in league/oauth2-server, but we set it explicitly so the
        // refresh-token TTL stays paired with single-use rotation even if the upstream default changes.
        $authCodeGrant->revokeRefreshTokens(true);

        $server->enableGrantType($authCodeGrant, $accessTokenTTL);

        $refreshTokenGrant = new PickwareRefreshTokenGrant(
            $this->refreshTokenRepository,
            $this->clientRepository,
            $this->privateKeyJwtClientAuthenticator,
            $this->connection,
            $this->retryableTransaction,
        );
        $refreshTokenGrant->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        $refreshTokenGrant->revokeRefreshTokens(true);

        $server->enableGrantType($refreshTokenGrant, $accessTokenTTL);

        return $server;
    }
}
