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

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\RefreshTokenTrait;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use Pickware\DalBundle\RetryableTransaction;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenEntity;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PickwareOAuthRefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    /**
     * Hash algorithm used to derive the row-lookup key from the plaintext refresh token.
     *
     * SHA-256 is sufficient because the tokens are high-entropy random strings (256 bits) —
     * a slow KDF would only add latency without security benefit.
     */
    private const HASH_ALGORITHM = 'sha256';

    /**
     * @param EntityRepository<EntityCollection<Entity>> $refreshTokenRepository
     * @param EntityRepository<EntityCollection<Entity>> $clientRepository
     */
    public function __construct(
        #[Autowire(service: PickwareOAuthRefreshTokenDefinition::ENTITY_NAME . '.repository')]
        private readonly EntityRepository $refreshTokenRepository,
        #[Autowire(service: PickwareOAuthClientDefinition::ENTITY_NAME . '.repository')]
        private readonly EntityRepository $clientRepository,
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
        private readonly OAuthGrantEligibility $grantEligibility,
        private readonly RetryableTransaction $retryableTransaction,
    ) {}

    public function getNewRefreshToken(): ?RefreshTokenEntityInterface
    {
        return new class implements RefreshTokenEntityInterface {
            use EntityTrait;
            use RefreshTokenTrait;
        };
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $context = Context::createDefaultContext();

        $accessToken = $refreshTokenEntity->getAccessToken();

        $clientCriteria = new Criteria();
        $clientCriteria->addFilter(new EqualsFilter('clientId', $accessToken->getClient()->getIdentifier()));
        $clientDalId = $this->clientRepository->searchIds($clientCriteria, $context)->firstId();
        if ($clientDalId === null) {
            throw new RuntimeException(sprintf(
                'OAuth client with clientId "%s" not found.',
                $accessToken->getClient()->getIdentifier(),
            ));
        }

        $scopes = array_map(
            fn($scope) => $scope->getIdentifier(),
            $accessToken->getScopes(),
        );

        $this->refreshTokenRepository->create([
            [
                'id' => Uuid::randomHex(),
                'tokenHash' => self::hashToken($refreshTokenEntity->getIdentifier()),
                'accessTokenJti' => $accessToken->getIdentifier(),
                'pickwareOAuthClientId' => $clientDalId,
                'userId' => $accessToken->getUserIdentifier(),
                'scopes' => $scopes,
                'expiresAt' => $refreshTokenEntity->getExpiryDateTime(),
            ],
        ], $context);
    }

    /**
     * @param string $tokenId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function revokeRefreshToken($tokenId): void
    {
        $consumed = $this->retryableTransaction->run($this->connection, function() use ($tokenId): bool {
            $parameters = ['tokenHash' => self::hashToken($tokenId)];
            $updatedRows = $this->connection->executeStatement(
                <<<'SQL'
                    UPDATE `pickware_oauth_refresh_token`
                    SET `revoked_at` = UTC_TIMESTAMP(3), `updated_at` = UTC_TIMESTAMP(3)
                    WHERE `token_hash` = :tokenHash
                      AND `revoked_at` IS NULL
                    SQL,
                $parameters,
            );
            if ($updatedRows > 0) {
                return true;
            }

            // A concurrent rotation can commit after League's reuse check, outside our read snapshot.
            $reused = $this->connection->fetchAssociative(
                <<<'SQL'
                    SELECT `id`, `user_id`, `pickware_oauth_client_id`
                    FROM `pickware_oauth_refresh_token`
                    WHERE `token_hash` = :tokenHash AND `revoked_at` IS NOT NULL AND `expires_at` > UTC_TIMESTAMP(3)
                    FOR UPDATE
                    SQL,
                $parameters,
            );
            if ($reused !== false) {
                $this->revokeRefreshTokenFamily(
                    Uuid::fromBytesToHex($reused['id']),
                    Uuid::fromBytesToHex($reused['user_id']),
                    Uuid::fromBytesToHex($reused['pickware_oauth_client_id']),
                );
            }

            return false;
        });

        if (!$consumed) {
            throw OAuthServerException::invalidGrant('Refresh token has been revoked');
        }
    }

    /**
     * @param string $tokenId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function isRefreshTokenRevoked($tokenId): bool
    {
        $context = Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('tokenHash', self::hashToken($tokenId)));
        $criteria->addAssociation('user');

        /** @var PickwareOAuthRefreshTokenEntity|null $refreshToken */
        $refreshToken = $this->refreshTokenRepository
            ->search($criteria, $context)
            ->first();

        if ($refreshToken === null) {
            return true;
        }

        // Defence-in-depth: an expired-but-not-revoked row is treated as revoked. League's
        // RefreshTokenGrant validates expiry from the encrypted refresh-token payload before
        // calling this method, so this is redundant on the happy path — but if a clock-skew
        // bug or future grant ever skipped that check, we would still refuse the token.
        if ($refreshToken->getExpiresAt() <= new DateTimeImmutable()) {
            return true;
        }

        if (!$this->grantEligibility->allowsGrant($refreshToken)) {
            return true;
        }

        if ($refreshToken->getRevokedAt() !== null) {
            // Reuse detection (RFC 6749 §10.4 / OAuth 2.0 Security BCP §4.14): the legitimate client
            // would never re-present a refresh token that has already been rotated or explicitly
            // revoked. Reaching this branch with a non-expired row therefore signals either
            //   (a) a stolen refresh token being replayed by an attacker after the legitimate
            //       client already rotated it, or
            //   (b) an explicitly revoked token being retried.
            // In both cases the safest response is to invalidate every other still-valid refresh
            // token for the same (user, client) family so the suspected attacker is locked out and
            // the legitimate user is forced to re-authenticate.
            $this->revokeRefreshTokenFamily(
                $refreshToken->getId(),
                $refreshToken->getUserId(),
                $refreshToken->getPickwareOAuthClientId(),
            );

            return true;
        }

        return false;
    }

    /**
     * Revokes all non-revoked, non-expired refresh tokens for the same (user, client) pair as the
     * given refresh token. Used as a reuse-detection countermeasure — see `isRefreshTokenRevoked`.
     *
     * Scoping by (user, client) rather than by per-chain `parent_id` deliberately trades precision
     * for simplicity: a user with multiple active devices on the same client will be logged out on
     * all of them, but no schema for chain tracking is required and the security guarantee is
     * strictly stronger.
     */
    private function revokeRefreshTokenFamily(string $reusedTokenId, string $userId, string $clientId): void
    {
        $updatedRows = $this->connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_oauth_refresh_token`
                SET `revoked_at` = UTC_TIMESTAMP(3), `updated_at` = UTC_TIMESTAMP(3)
                WHERE `user_id` = :userId
                  AND `pickware_oauth_client_id` = :clientId
                  AND `revoked_at` IS NULL
                SQL,
            [
                'userId' => Uuid::fromHexToBytes($userId),
                'clientId' => Uuid::fromHexToBytes($clientId),
            ],
        );

        $logContext = [
            'userId' => $userId,
            'pickwareOAuthClientId' => $clientId,
            'reusedRefreshTokenId' => $reusedTokenId,
            'familyMembersRevoked' => $updatedRows,
        ];

        // A replay that takes nothing still-valid down is a client retrying a token it never
        // managed to rotate, not an attacker holding a stolen one — only the latter is worth
        // alerting on, and the two need distinct messages because Sentry groups log events by
        // message rather than by level.
        if ($updatedRows === 0) {
            $this->logger->info(
                'Pickware OAuth: refresh token replayed after its family was already revoked.',
                $logContext,
            );

            return;
        }

        $this->logger->warning(
            'Pickware OAuth: refresh token reuse detected — revoked entire (user, client) family.',
            $logContext,
        );
    }

    /**
     * Hashes the plaintext refresh token into the deterministic lookup key persisted in
     * `pickware_oauth_refresh_token.token_hash`.
     */
    public static function hashToken(string $plaintextToken): string
    {
        return hash(self::HASH_ALGORITHM, $plaintextToken);
    }
}
