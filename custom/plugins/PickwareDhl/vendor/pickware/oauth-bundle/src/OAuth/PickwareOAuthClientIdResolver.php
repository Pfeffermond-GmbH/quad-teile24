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
use Lcobucci\JWT\UnencryptedToken;
use Shopware\Core\PlatformRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

class PickwareOAuthClientIdResolver
{
    public function __construct(
        #[Autowire(service: 'shopware.jwt_config')]
        private readonly Configuration $shopwareJwtConfig,
    ) {}

    // Null when the request was not authenticated with an access token the Pickware OAuth server issued.
    public function resolveClientId(Request $request): ?string
    {
        if (!$request->attributes->has(PlatformRequest::ATTRIBUTE_OAUTH_ACCESS_TOKEN_ID)) {
            return null;
        }

        // Shopware already validated this token for the request, but keeps only `aud` (the shop URL) as the client id.
        $jwt = trim((string) preg_replace('/^\\s*Bearer\\s/', '', $request->headers->get('Authorization', '')));
        if ($jwt === '') {
            return null;
        }
        $token = $this->shopwareJwtConfig->parser()->parse($jwt);
        if (!$token instanceof UnencryptedToken) {
            return null;
        }
        $clientId = $token->claims()->get('client_id');

        return is_string($clientId) ? $clientId : null;
    }
}
