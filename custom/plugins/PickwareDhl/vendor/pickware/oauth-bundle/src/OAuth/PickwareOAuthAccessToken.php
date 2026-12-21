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
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Token;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * RFC 9068-style JWT access token signed with Shopware's own JWT configuration.
 *
 * Shopware's bearer validator only enforces signature, time-based claims, and revocation, so we
 * still emit `iss`, `aud`, and `typ=at+jwt` for RFC-compliant resource servers that validate them.
 */
#[Exclude]
class PickwareOAuthAccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;
    use EntityTrait;
    use TokenEntityTrait;

    // Named arguments prevent issuer and audience URLs from being swapped accidentally.
    /**
     * @param string $resourceServerIdentifier Used as the RFC 9068 `aud` claim, not the OAuth client_id.
     * @param string $issuer Used as the RFC 9068 `iss` claim and must match the advertised issuer metadata.
     * @param list<ScopeEntityInterface> $scopes
     */
    public function __construct(
        private readonly string $resourceServerIdentifier,
        private readonly string $issuer,
        ClientEntityInterface $client,
        ?string $userIdentifier,
        array $scopes,
        private readonly Configuration $shopwareJwtConfig,
    ) {
        $this->setClient($client);
        $this->setUserIdentifier($userIdentifier);
        foreach ($scopes as $scope) {
            $this->addScope($scope);
        }
    }

    /** Reuse Shopware's JWT configuration so issuance and verification stay in lockstep. */
    public function initJwtConfiguration(): void
    {
        $this->jwtConfiguration = $this->shopwareJwtConfig;
    }

    /** Keep both league/oauth2-server v8 and v9 stringification entry points available. */
    public function __toString(): string
    {
        return $this->convertToJWT()->toString();
    }

    public function toString(): string
    {
        return $this->convertToJWT()->toString();
    }

    /** Emit RFC 9068 claims plus Shopware's non-standard scopes array. */
    private function convertToJWT(): Token
    {
        $this->initJwtConfiguration();

        $scopeIdentifiers = array_map(
            static fn($scope) => $scope->getIdentifier(),
            $this->getScopes(),
        );

        // RFC 7519 permits fractional NumericDate values, but RFC 9068 examples use integer seconds.
        $now = new DateTimeImmutable('@' . time());
        $expiresAt = new DateTimeImmutable('@' . $this->getExpiryDateTime()->getTimestamp());

        return $this->jwtConfiguration->builder()
            ->withHeader('typ', 'at+jwt')
            ->permittedFor($this->resourceServerIdentifier)
            ->issuedBy($this->issuer)
            ->identifiedBy($this->getIdentifier())
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($expiresAt)
            ->relatedTo((string) $this->getUserIdentifier())
            ->withClaim('client_id', $this->getClient()->getIdentifier())
            ->withClaim('scope', implode(' ', $scopeIdentifiers))
            // Shopware's bearer validator reads this non-standard array claim instead of RFC 9068's `scope` string.
            ->withClaim('scopes', $scopeIdentifiers)
            ->getToken($this->jwtConfiguration->signer(), $this->jwtConfiguration->signingKey());
    }
}
