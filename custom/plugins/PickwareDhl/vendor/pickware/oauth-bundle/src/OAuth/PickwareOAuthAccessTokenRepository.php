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

use Lcobucci\JWT\Configuration;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PickwareOAuthAccessTokenRepository implements AccessTokenRepositoryInterface
{
    /**
     * @param Configuration $shopwareJwtConfig Shopware's central `shopware.jwt_config`.
     *     Forwarded to {@see PickwareOAuthAccessToken::__construct()} so issued tokens are
     *     signed with the same signer/key Shopware uses to verify them.
     */
    public function __construct(
        private readonly PickwareOAuthUrls $urls,
        #[Autowire(service: 'shopware.jwt_config')]
        private readonly Configuration $shopwareJwtConfig,
    ) {}

    /**
     * @param list<ScopeEntityInterface> $scopes
     * @param string|null $userIdentifier
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function getNewToken(
        ClientEntityInterface $clientEntity,
        array $scopes,
        $userIdentifier = null,
    ): AccessTokenEntityInterface {
        return new PickwareOAuthAccessToken(
            resourceServerIdentifier: $this->urls->getResourceServerIdentifier(),
            issuer: $this->urls->getIssuerUrl(),
            client: $clientEntity,
            userIdentifier: $userIdentifier,
            scopes: $scopes,
            shopwareJwtConfig: $this->shopwareJwtConfig,
        );
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        // Access tokens are self-contained JWTs and do not need to be persisted.
    }

    /**
     * @param string $tokenId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function revokeAccessToken($tokenId): void
    {
        // Access tokens are self-contained JWTs and cannot be individually revoked. The
        // compensating control is the deliberately short access-token TTL configured in
        // AuthorizationServerFactory (see the comment there for the rationale and the
        // contract on extending it).
    }

    /**
     * @param string $tokenId
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function isAccessTokenRevoked($tokenId): bool
    {
        // No persistence to consult; revocation is approximated by waiting out the short
        // access-token TTL set in AuthorizationServerFactory. See the rationale there.
        return false;
    }
}
