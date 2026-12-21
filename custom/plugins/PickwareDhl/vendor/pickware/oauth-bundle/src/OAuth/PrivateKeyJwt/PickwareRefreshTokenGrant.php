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
use Doctrine\DBAL\Connection;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Pickware\DalBundle\RetryableTransaction;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\OAuth\PickwareOAuthClientRepository;
use Psr\Http\Message\ServerRequestInterface;
use Shopware\Core\Framework\Uuid\Uuid;

class PickwareRefreshTokenGrant extends RefreshTokenGrant
{
    use PrivateKeyJwtGrantClientValidationTrait;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        PickwareOAuthClientRepository $clientRepository,
        PrivateKeyJwtClientAuthenticator $clientAuthenticator,
        private readonly Connection $connection,
        private readonly RetryableTransaction $retryableTransaction,
    ) {
        parent::__construct($refreshTokenRepository);
        $this->configurePrivateKeyJwtClientValidation($clientRepository, $clientAuthenticator);
    }

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL,
    ): ResponseTypeInterface {
        $result = $this->retryableTransaction->run($this->connection, function() use ($request, $responseType, $accessTokenTTL) {
            try {
                return parent::respondToAccessTokenRequest($request, $responseType, $accessTokenTTL);
            } catch (OAuthServerException $exception) {
                // A rejected replay must still commit family revocation and spend the client assertion.
                return $exception;
            }
        });

        if ($result instanceof OAuthServerException) {
            throw $result;
        }

        return $result;
    }

    /**
     * @param string $clientId
     * @return array<string, mixed>
     */
    protected function validateOldRefreshToken(ServerRequestInterface $request, $clientId): array
    {
        $token = parent::validateOldRefreshToken($request, $clientId);
        // A CIMD refresh must revoke either the original token or its replacement, never run between the two.
        $activeClientId = $this->connection->fetchOne(
            <<<'SQL'
                SELECT `client_id` FROM `pickware_oauth_client`
                WHERE `client_id` = :clientId AND `is_active` = 1
                  AND (`registration_type` <> :cimd OR `cimd_document_hash` IS NOT NULL)
                LOCK IN SHARE MODE
                SQL,
            [
                'clientId' => $clientId,
                'cimd' => ClientRegistrationType::ClientIdMetadataDocument->value,
            ],
        );
        if ($activeClientId !== $clientId) {
            throw OAuthServerException::invalidClient($request);
        }

        // Serialize rotation with password changes before League consumes the old token.
        $this->connection->fetchOne(
            'SELECT `id` FROM `user` WHERE `id` = :userId FOR UPDATE',
            ['userId' => Uuid::fromHexToBytes($token['user_id'])],
        );

        return $token;
    }
}
