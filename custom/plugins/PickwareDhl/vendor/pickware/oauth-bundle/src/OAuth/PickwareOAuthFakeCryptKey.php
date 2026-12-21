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

use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Grant\AbstractGrant;

/**
 * No-op {@see CryptKey} shim that satisfies the type contract on
 * {@see AuthorizationServer::__construct()} (and the matching
 * {@see AbstractGrant::setPrivateKey()} flow inside the league
 * framework) without requiring a real RSA private key file on disk.
 *
 * Why this exists:
 * - The league framework hard-types its `$privateKey` as `CryptKey`, and `CryptKey`'s own
 *   constructor will throw `LogicException('Invalid key supplied')` for an empty or
 *   non-PEM string. We cannot pass a "no key" placeholder via `new CryptKey(...)`.
 * - Shopware itself solved this in 6.6/6.7 by shipping `Shopware\Core\Framework\Api\OAuth\FakeCryptKey`,
 *   but that class is `@internal` and `final` — using it would couple this bundle to
 *   reserved-for-removal core API.
 * - Our access tokens do not use the league framework's RSA-based JWT signing path: see
 *   {@see PickwareOAuthAccessToken::initJwtConfiguration()}, which builds its own
 *   HMAC-SHA256 `Configuration` from `APP_SECRET` and never reads `$this->privateKey`'s
 *   contents. A no-op `CryptKey` is therefore both type-safe and behaviorally inert.
 *
 * The class deliberately bypasses `parent::__construct()` (which would otherwise validate
 * the key contents) and overrides every public method that would expose the absent key
 * material so callers see consistent, harmless empty values rather than reading
 * uninitialised properties.
 */
class PickwareOAuthFakeCryptKey extends CryptKey
{
    // phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
    /** @noinspection MagicMethodsValidityInspection */
    public function __construct()
    {
        // Intentionally do not call parent::__construct(): the parent validates that the
        // supplied string is either a PEM-formatted key or a readable key file, neither of
        // which we have or want here. See class-level docblock for the full rationale.
    }
    // phpcs:enable PSR2.Methods.MethodDeclaration.Underscore

    public function getKeyContents(): string
    {
        return '';
    }

    public function getKeyPath(): string
    {
        return '';
    }

    public function getPassPhrase(): ?string
    {
        return null;
    }
}
