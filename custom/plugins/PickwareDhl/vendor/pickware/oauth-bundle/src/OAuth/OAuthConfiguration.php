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

final class OAuthConfiguration
{
    public const RESPONSE_TYPES_SUPPORTED = ['code'];
    public const GRANT_TYPES_SUPPORTED = [
        'authorization_code',
        'refresh_token',
    ];
    public const CODE_CHALLENGE_METHODS_SUPPORTED = ['S256'];
    public const TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC = 'client_secret_basic';
    public const TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST = 'client_secret_post';
    public const TOKEN_ENDPOINT_AUTH_METHOD_NONE = 'none';
    public const TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT = 'private_key_jwt';
    public const TOKEN_ENDPOINT_AUTH_SIGNING_ALG_RS256 = 'RS256';
    public const TOKEN_ENDPOINT_AUTH_METHODS_REQUIRING_CLIENT_SECRET = [
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC,
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST,
    ];
    public const CONFIDENTIAL_TOKEN_ENDPOINT_AUTH_METHODS = [
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC,
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST,
        self::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT,
    ];
    public const TOKEN_ENDPOINT_AUTH_METHODS_SUPPORTED = [
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC,
        self::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST,
        self::TOKEN_ENDPOINT_AUTH_METHOD_NONE,
        self::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT,
    ];
    public const TOKEN_ENDPOINT_AUTH_SIGNING_ALG_VALUES_SUPPORTED = [
        self::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_RS256,
    ];
}
