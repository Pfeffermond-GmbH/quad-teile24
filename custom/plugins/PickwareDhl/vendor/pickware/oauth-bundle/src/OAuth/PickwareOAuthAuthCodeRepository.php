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
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AuthCodeTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use LogicException;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeCollection;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PickwareOAuthAuthCodeRepository implements AuthCodeRepositoryInterface
{
    /**
     * Hash algorithm used to derive the row-lookup key from the plaintext authorization code.
     *
     * SHA-256 is sufficient because the codes are high-entropy random strings (256 bits) —
     * a slow KDF would only add latency without security benefit.
     */
    private const HASH_ALGORITHM = 'sha256';

    /**
     * @param EntityRepository<PickwareOAuthAuthorizationCodeCollection> $authorizationCodeRepository
     */
    public function __construct(
        #[Autowire(service: PickwareOAuthAuthorizationCodeDefinition::ENTITY_NAME . '.repository')]
        private readonly EntityRepository $authorizationCodeRepository,
        private readonly Connection $connection,
        private readonly OAuthGrantEligibility $grantEligibility,
    ) {}

    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return new class implements AuthCodeEntityInterface {
            use AuthCodeTrait;
            use EntityTrait;
            use TokenEntityTrait;
        };
    }

    /**
     * Always throws.
     *
     * League's `AuthCodeEntityInterface` does not carry PKCE state, so any caller routing
     * through this entry-point would necessarily persist `null` code-challenge fields.
     * Pickware OAuth requires PKCE on every authorization, so the production flow goes
     * through `ConsentController` → {@see createAuthCode} with the challenge populated.
     * This method exists only because the league interface mandates it; refusing here
     * (rather than silently inserting a row without PKCE) ensures any future wiring of a
     * stock league grant fails loudly instead of degrading the security model.
     */
    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        throw new LogicException(
            'persistNewAuthCode() is not supported. Pickware OAuth requires PKCE on every '
            . 'authorization; use createAuthCode() with code_challenge populated instead.',
        );
    }

    /**
     * Persists an authorization-code row.
     *
     * Pickware OAuth requires PKCE on every authorization, so `$codeChallenge` and
     * `$codeChallengeMethod` are non-nullable: a caller that cannot supply them must not
     * reach this method. `persistNewAuthCode` (the league interface entry-point) throws
     * before delegating here, and the production `ConsentController` validates both
     * fields up-front, so reaching this method with an empty PKCE input is a programmer
     * error.
     *
     * @param list<string> $scopes
     */
    public function createAuthCode(
        string $codeIdentifier,
        string $clientDalId,
        string $userId,
        array $scopes,
        string $redirectUri,
        string $codeChallenge,
        string $codeChallengeMethod,
        DateTimeImmutable $expiresAt,
    ): void {
        $this->authorizationCodeRepository->create([
            [
                'id' => Uuid::randomHex(),
                'codeHash' => self::hashCode($codeIdentifier),
                'pickwareOAuthClientId' => $clientDalId,
                'userId' => $userId,
                'scopes' => $scopes,
                'redirectUri' => $redirectUri,
                'codeChallenge' => $codeChallenge,
                'codeChallengeMethod' => $codeChallengeMethod,
                'expiresAt' => $expiresAt,
            ],
        ], Context::createDefaultContext());
    }

    /**
     * @param string $codeId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function revokeAuthCode($codeId): void
    {
        $updatedRows = $this->connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_oauth_authorization_code`
                SET `revoked_at` = UTC_TIMESTAMP(3), `updated_at` = UTC_TIMESTAMP(3)
                WHERE `code_hash` = :codeHash
                  AND `revoked_at` IS NULL
                SQL,
            ['codeHash' => self::hashCode($codeId)],
        );

        if ($updatedRows === 0) {
            throw OAuthServerException::invalidGrant('Authorization code has been revoked');
        }
    }

    /**
     * @param string $codeId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function isAuthCodeRevoked($codeId): bool
    {
        $context = Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('codeHash', self::hashCode($codeId)));
        $criteria->addAssociation('user');

        $authCode = $this->authorizationCodeRepository
            ->search($criteria, $context)
            ->first();

        if ($authCode === null || $authCode->getRevokedAt() !== null) {
            return true;
        }

        return !$this->grantEligibility->allowsGrant($authCode);
    }

    /**
     * Hashes the plaintext authorization code into the deterministic lookup key persisted in
     * `pickware_oauth_authorization_code.code_hash`.
     */
    private static function hashCode(string $plaintextCode): string
    {
        return hash(self::HASH_ALGORITHM, $plaintextCode);
    }
}
