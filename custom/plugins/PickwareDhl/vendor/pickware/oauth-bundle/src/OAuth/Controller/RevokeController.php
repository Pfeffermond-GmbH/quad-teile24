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

use Doctrine\DBAL\Connection;
use Exception;
use League\OAuth2\Server\CryptTrait;
use Pickware\OAuthBundle\OAuth\OAuthAccessSubscriber;
use Pickware\OAuthBundle\OAuth\PickwareOAuthRefreshTokenRepository;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\Annotation\UnvalidatedRequestAccess;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class RevokeController
{
    use CryptTrait;

    public const ROUTE_PATH = '/api/_action/pickware-oauth/revoke';

    public function __construct(
        private readonly Connection $connection,
        #[Autowire(param: 'kernel.secret')]
        string $encryptionKey,
    ) {
        $this->setEncryptionKey($encryptionKey);
    }

    #[UnvalidatedRequestAccess(
        reason: 'OAuth token revocation (RFC 7009) answers every token it cannot revoke with the same success: the '
            . 'token is only decrypted with the server key, which rejects any forged or tampered token, and only a '
            . 'refresh token of the authenticated user is revoked.',
    )]
    #[Route(
        path: self::ROUTE_PATH,
        methods: ['POST'],
        defaults: ['auth_required' => true],
    )]
    public function revoke(Request $request, Context $context): JsonResponse
    {
        try {
            $payload = $request->toArray();
        } catch (Exception) {
            return new JsonResponse(['revoked' => true]);
        }
        $token = $payload['token'] ?? '';

        if (!is_string($token) || $token === '') {
            return new JsonResponse(['revoked' => true]);
        }

        $source = $context->getSource();
        if (!$source instanceof AdminApiSource || $source->getUserId() === null) {
            return new JsonResponse(['revoked' => true]);
        }

        try {
            $decryptedToken = $this->decrypt($token);
            $tokenData = Json::decodeToArray($decryptedToken);
        } catch (Exception) {
            // Either decryption failed (wrong key, tampered ciphertext) or the cleartext is
            // not JSON (corrupted row or pre-existing token from a future payload shape).
            // Return the same uniform response per RFC 7009 so callers cannot distinguish
            // "invalid token" from "valid token of unknown shape".
            return new JsonResponse(['revoked' => true]);
        }

        $clientId = $request->attributes->get(OAuthAccessSubscriber::CLIENT_ID);
        if ($clientId !== null && ($tokenData['client_id'] ?? null) !== $clientId) {
            return new JsonResponse(['revoked' => true]);
        }

        $tokenId = $tokenData['refresh_token_id'] ?? null;
        if (!is_string($tokenId) || $tokenId === '') {
            return new JsonResponse(['revoked' => true]);
        }

        $this->connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_oauth_refresh_token`
                SET `revoked_at` = UTC_TIMESTAMP(3), `updated_at` = UTC_TIMESTAMP(3)
                WHERE `token_hash` = :tokenHash AND `user_id` = UNHEX(:userId) AND `revoked_at` IS NULL
                SQL,
            [
                'tokenHash' => PickwareOAuthRefreshTokenRepository::hashToken($tokenId),
                'userId' => $source->getUserId(),
            ],
        );

        return new JsonResponse(['revoked' => true]);
    }
}
