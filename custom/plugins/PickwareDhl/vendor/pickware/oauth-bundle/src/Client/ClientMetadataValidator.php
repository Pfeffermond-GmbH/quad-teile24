<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client;

use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use Pickware\OAuthBundle\OAuth\OAuthConfiguration;
use Pickware\OAuthBundle\OAuth\PickwareOAuthScopeRepository;

class ClientMetadataValidator
{
    private const MAX_URI_LENGTH = 2048;
    private const MAX_METADATA_STRING_LENGTH = 255;
    private const MAX_CONTACT_COUNT = 10;
    private const MAX_REDIRECT_URI_COUNT = 20;

    // RFC 8252 §7.3 lists only the IP literals; `localhost` is accepted despite §8.3 because native clients such as Claude Code register it.
    private const LOOPBACK_REDIRECT_HOSTS = [
        'localhost',
        '127.0.0.1',
        '[::1]',
    ];

    public function __construct(
        private readonly PickwareOAuthScopeRepository $scopeRepository,
    ) {}

    public function validateRedirectUris(mixed $redirectUris): void
    {
        if (!is_array($redirectUris) || $redirectUris === []) {
            throw new ClientMetadataValidationException(
                'The redirectUris field must be a non-empty array.',
                'invalid_redirect_uri',
            );
        }
        if (count($redirectUris) > self::MAX_REDIRECT_URI_COUNT) {
            throw new ClientMetadataValidationException(
                sprintf('At most %d redirectUris may be registered.', self::MAX_REDIRECT_URI_COUNT),
                'invalid_redirect_uri',
            );
        }

        foreach ($redirectUris as $uri) {
            if (!is_string($uri) || $uri === '') {
                throw new ClientMetadataValidationException(
                    'Each redirect URI must be a non-empty string.',
                    'invalid_redirect_uri',
                );
            }
            if (mb_strlen($uri) > self::MAX_URI_LENGTH) {
                throw new ClientMetadataValidationException(
                    sprintf('Redirect URI must be at most %d characters long.', self::MAX_URI_LENGTH),
                    'invalid_redirect_uri',
                );
            }

            $parsed = parse_url($uri);
            if ($parsed === false || !isset($parsed['scheme'], $parsed['host'])) {
                throw new ClientMetadataValidationException(
                    sprintf('Redirect URI "%s" must be an absolute URI.', $uri),
                    'invalid_redirect_uri',
                );
            }

            if (isset($parsed['fragment'])) {
                throw new ClientMetadataValidationException(
                    sprintf('Redirect URI "%s" must not contain a fragment component.', $uri),
                    'invalid_redirect_uri',
                );
            }

            if ($parsed['scheme'] !== 'https' && !$this->isLoopbackRedirectUri($uri)) {
                throw new ClientMetadataValidationException(
                    sprintf('Redirect URI "%s" must use HTTPS.', $uri),
                    'invalid_redirect_uri',
                );
            }
        }
    }

    /**
     * @param list<string> $registeredRedirectUris
     */
    public function isRegisteredRedirectUri(string $redirectUri, array $registeredRedirectUris): bool
    {
        if (in_array($redirectUri, $registeredRedirectUris, true)) {
            return true;
        }
        if (!$this->isLoopbackRedirectUri($redirectUri)) {
            return false;
        }

        // RFC 8252 §7.3: native clients bind an ephemeral port per invocation, so the port must not take part in the match.
        $normalizedRedirectUri = $this->normalizeLoopbackRedirectUri($redirectUri);
        foreach ($registeredRedirectUris as $registeredRedirectUri) {
            if (
                $this->isLoopbackRedirectUri($registeredRedirectUri)
                && $this->normalizeLoopbackRedirectUri($registeredRedirectUri) === $normalizedRedirectUri
            ) {
                return true;
            }
        }

        return false;
    }

    private function isLoopbackRedirectUri(string $uri): bool
    {
        try {
            $parsedUri = new Uri($uri);
        } catch (MalformedUriException) {
            return false;
        }

        return $parsedUri->getScheme() === 'http'
            && $parsedUri->getUserInfo() === ''
            && in_array($parsedUri->getHost(), self::LOOPBACK_REDIRECT_HOSTS, true);
    }

    private function normalizeLoopbackRedirectUri(string $uri): string
    {
        $parsedUri = new Uri($uri);

        return (string) $parsedUri
            ->withPort(null)
            ->withPath($parsedUri->getPath() === '' ? '/' : $parsedUri->getPath());
    }

    public function validateScopeString(mixed $scopeString): void
    {
        if ($scopeString !== null && !is_string($scopeString)) {
            throw new ClientMetadataValidationException('The scope field must be a space-separated string.');
        }
    }

    public function validateTokenEndpointAuthMethod(mixed $method): void
    {
        $supported = OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHODS_SUPPORTED;
        if (!in_array($method, $supported, true)) {
            throw new ClientMetadataValidationException(
                sprintf(
                    'Unsupported token_endpoint_auth_method. Supported methods: %s.',
                    implode(', ', $supported),
                ),
            );
        }
    }

    public function validateTokenEndpointAuthSigningAlg(mixed $alg): void
    {
        if (!in_array($alg, OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_VALUES_SUPPORTED, true)) {
            throw new ClientMetadataValidationException(
                sprintf(
                    'Unsupported token_endpoint_auth_signing_alg. Supported algorithms: %s.',
                    implode(', ', OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_VALUES_SUPPORTED),
                ),
            );
        }
    }

    public function validateHttpsUri(mixed $uri, string $fieldName): void
    {
        if (!is_string($uri) || $uri === '') {
            throw new ClientMetadataValidationException(sprintf('The %s field must be a non-empty string.', $fieldName));
        }
        if (mb_strlen($uri) > self::MAX_URI_LENGTH) {
            throw new ClientMetadataValidationException(sprintf('%s must be at most %d characters long.', $fieldName, self::MAX_URI_LENGTH));
        }

        $parsed = parse_url($uri);
        if ($parsed === false || !isset($parsed['scheme'], $parsed['host'])) {
            throw new ClientMetadataValidationException(sprintf('%s "%s" must be an absolute URI.', $fieldName, $uri));
        }
        if ($parsed['scheme'] !== 'https') {
            throw new ClientMetadataValidationException(sprintf('%s "%s" must use HTTPS.', $fieldName, $uri));
        }
        if (isset($parsed['user']) || isset($parsed['pass'])) {
            throw new ClientMetadataValidationException(sprintf('%s "%s" must not contain userinfo.', $fieldName, $uri));
        }
        if (isset($parsed['fragment'])) {
            throw new ClientMetadataValidationException(sprintf('%s "%s" must not contain a fragment component.', $fieldName, $uri));
        }
    }

    public function validateOptionalHttpsUri(mixed $uri, string $fieldName): void
    {
        if ($uri === null) {
            return;
        }

        $this->validateHttpsUri($uri, $fieldName);
    }

    public function validateOptionalString(mixed $value, string $fieldName): void
    {
        if ($value === null) {
            return;
        }
        if (!is_string($value)) {
            throw new ClientMetadataValidationException(sprintf('The %s field must be a string.', $fieldName));
        }
        if (mb_strlen($value) > self::MAX_METADATA_STRING_LENGTH) {
            throw new ClientMetadataValidationException(sprintf(
                'The %s field must be at most %d characters long.',
                $fieldName,
                self::MAX_METADATA_STRING_LENGTH,
            ));
        }
    }

    public function validateContacts(mixed $contacts): void
    {
        if ($contacts === null) {
            return;
        }
        if (!is_array($contacts) || !array_is_list($contacts)) {
            throw new ClientMetadataValidationException('The contacts field must be a list of strings.');
        }
        if (count($contacts) > self::MAX_CONTACT_COUNT) {
            throw new ClientMetadataValidationException(sprintf('At most %d contacts may be registered.', self::MAX_CONTACT_COUNT));
        }
        foreach ($contacts as $contact) {
            if (!is_string($contact) || $contact === '' || mb_strlen($contact) > self::MAX_METADATA_STRING_LENGTH) {
                throw new ClientMetadataValidationException(sprintf(
                    'Each contact must be a non-empty string of at most %d characters.',
                    self::MAX_METADATA_STRING_LENGTH,
                ));
            }
        }
    }

    public function validateGrantTypes(mixed $grantTypes): void
    {
        $supported = OAuthConfiguration::GRANT_TYPES_SUPPORTED;
        $this->validateGrantTypeList($grantTypes);

        foreach ($grantTypes as $grantType) {
            if (!in_array($grantType, $supported, true)) {
                throw new ClientMetadataValidationException(
                    sprintf(
                        'Unsupported grant_type "%s". Supported grant types: %s.',
                        $grantType,
                        implode(', ', $supported),
                    ),
                );
            }
        }
    }

    /**
     * @phpstan-assert list<string> $grantTypes
     */
    private function validateGrantTypeList(mixed $grantTypes): void
    {
        if (!is_array($grantTypes) || $grantTypes === [] || !array_is_list($grantTypes)) {
            throw new ClientMetadataValidationException('The grant_types field must be a non-empty list of strings.');
        }
        foreach ($grantTypes as $grantType) {
            if (!is_string($grantType)) {
                throw new ClientMetadataValidationException('The grant_types field must be a non-empty list of strings.');
            }
        }
    }

    public function validateAllowedScopes(mixed $allowedScopes): void
    {
        if (!is_array($allowedScopes)) {
            throw new ClientMetadataValidationException('The allowedScopes field must be an array.');
        }

        $recognizedScopes = $this->scopeRepository->getRecognizedScopes();
        foreach ($allowedScopes as $scope) {
            if (!is_string($scope) || $scope === '') {
                throw new ClientMetadataValidationException('Each allowed scope must be a non-empty string.');
            }
            if (!in_array($scope, $recognizedScopes, true)) {
                throw new ClientMetadataValidationException(sprintf('Unsupported scope "%s".', $scope));
            }
        }
    }

    /** @return list<string> */
    public function normalizeScopeString(string $scopeString): array
    {
        if ($scopeString === '') {
            return [];
        }

        return $this->normalizeScopes(explode(' ', $scopeString));
    }

    /**
     * @param list<string> $scopes
     * @return list<string>
     */
    public function normalizeScopes(array $scopes): array
    {
        return array_values(array_unique(array_intersect(
            array_values(array_filter(
                $scopes,
                static fn(string $scope): bool => $scope !== '',
            )),
            $this->scopeRepository->getRecognizedScopes(),
        )));
    }

    /**
     * Validates RFC 7591 client metadata from a snake_case payload and returns a normalized ClientMetadata DTO.
     *
     * This is the single validation entry point for client registration flows.
     *
     * @param array<string, mixed> $payload
     * @throws ClientMetadataValidationException on validation failure
     */
    public function validateAndNormalize(array $payload): ClientMetadata
    {
        if ($payload !== [] && array_is_list($payload)) {
            throw new ClientMetadataValidationException('Request body must be a JSON object.');
        }

        $this->validateRedirectUris($payload['redirect_uris'] ?? null);
        /** @var list<string> $redirectUris */
        $redirectUris = $payload['redirect_uris'];
        $scopeString = $payload['scope'] ?? null;
        $this->validateScopeString($scopeString);

        $tokenEndpointAuthMethod = $payload['token_endpoint_auth_method'] ?? OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC;
        $this->validateTokenEndpointAuthMethod($tokenEndpointAuthMethod);
        if ($tokenEndpointAuthMethod === OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT) {
            throw new ClientMetadataValidationException(
                'Dynamic Client Registration with private_key_jwt is not supported. Use CIMD with jwks_uri instead.',
            );
        }

        $grantTypes = $payload['grant_types'] ?? OAuthConfiguration::GRANT_TYPES_SUPPORTED;
        $this->validateGrantTypes($grantTypes);

        $this->validateOptionalMetadata($payload);

        // Per RFC 7591, default to all recognized scopes when omitted, so DCR clients get the broadest capability set without prior discovery.
        $requestedScopes = is_string($scopeString) ? $this->normalizeScopeString($scopeString) : $this->scopeRepository->getRecognizedScopes();

        return new ClientMetadata(
            redirectUris: array_values($redirectUris),
            tokenEndpointAuthMethod: $tokenEndpointAuthMethod,
            grantTypes: $grantTypes,
            responseTypes: $payload['response_types'] ?? OAuthConfiguration::RESPONSE_TYPES_SUPPORTED,
            clientName: $payload['client_name'] ?? 'Dynamically registered client',
            allowedScopes: $requestedScopes,
            scope: implode(' ', $requestedScopes),
            softwareId: $payload['software_id'] ?? null,
            softwareVersion: $payload['software_version'] ?? null,
            logoUri: $payload['logo_uri'] ?? null,
            clientUri: $payload['client_uri'] ?? null,
            tosUri: $payload['tos_uri'] ?? null,
            policyUri: $payload['policy_uri'] ?? null,
            contacts: $payload['contacts'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @param string $expectedClientId the URL the document was fetched from
     * @throws ClientMetadataValidationException
     *
     * CIMD binds `client_id` to the fetch URL and has no channel for shared-secret delivery.
     */
    public function validateAndNormalizeCimdDocument(array $payload, string $expectedClientId): ClientMetadata
    {
        if ($payload !== [] && array_is_list($payload)) {
            throw new ClientMetadataValidationException('CIMD document must be a JSON object.');
        }

        $declaredClientId = $payload['client_id'] ?? null;
        if (!is_string($declaredClientId) || $declaredClientId !== $expectedClientId) {
            throw new ClientMetadataValidationException(
                'CIMD document `client_id` must equal the URL the document was fetched from.',
            );
        }

        $tokenEndpointAuthMethod = $payload['token_endpoint_auth_method'] ?? OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_NONE;
        if (
            in_array($tokenEndpointAuthMethod, [
                OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_BASIC,
                OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST,
            ], true)
        ) {
            throw new ClientMetadataValidationException(
                'CIMD documents must not declare a shared-secret `token_endpoint_auth_method`.',
            );
        }
        if (
            !in_array($tokenEndpointAuthMethod, [
                OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_NONE,
                OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT,
            ], true)
        ) {
            throw new ClientMetadataValidationException(sprintf(
                'Unsupported token_endpoint_auth_method "%s" for CIMD.',
                is_string($tokenEndpointAuthMethod) ? $tokenEndpointAuthMethod : gettype($tokenEndpointAuthMethod),
            ));
        }

        $jwksUri = $payload['jwks_uri'] ?? null;
        $tokenEndpointAuthSigningAlg = $payload['token_endpoint_auth_signing_alg'] ?? null;
        if ($tokenEndpointAuthMethod === OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT) {
            if (array_key_exists('jwks', $payload)) {
                throw new ClientMetadataValidationException(
                    'CIMD documents with private_key_jwt must use jwks_uri. Inline jwks is not supported.',
                );
            }
            $this->validateHttpsUri($jwksUri, 'jwks_uri');
            /** @var string $jwksUri */
            $tokenEndpointAuthSigningAlg ??= OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_RS256;
            $this->validateTokenEndpointAuthSigningAlg($tokenEndpointAuthSigningAlg);
        } else {
            $jwksUri = null;
            $tokenEndpointAuthSigningAlg = null;
        }

        if (array_key_exists('client_secret', $payload) || array_key_exists('client_secret_expires_at', $payload)) {
            throw new ClientMetadataValidationException(
                'CIMD documents must not include `client_secret` or `client_secret_expires_at`.',
            );
        }

        $this->validateRedirectUris($payload['redirect_uris'] ?? null);
        /** @var list<string> $redirectUris */
        $redirectUris = $payload['redirect_uris'];

        $scopeString = $payload['scope'] ?? null;
        $this->validateScopeString($scopeString);

        $grantTypes = $this->normalizeCimdGrantTypes($payload['grant_types'] ?? OAuthConfiguration::GRANT_TYPES_SUPPORTED);

        $this->validateOptionalMetadata($payload);

        $requestedScopes = is_string($scopeString) ? $this->normalizeScopeString($scopeString) : $this->scopeRepository->getRecognizedScopes();

        return new ClientMetadata(
            redirectUris: array_values($redirectUris),
            tokenEndpointAuthMethod: $tokenEndpointAuthMethod,
            grantTypes: $grantTypes,
            responseTypes: $payload['response_types'] ?? OAuthConfiguration::RESPONSE_TYPES_SUPPORTED,
            clientName: $payload['client_name'] ?? 'CIMD client',
            allowedScopes: $requestedScopes,
            scope: implode(' ', $requestedScopes),
            softwareId: $payload['software_id'] ?? null,
            softwareVersion: $payload['software_version'] ?? null,
            logoUri: $payload['logo_uri'] ?? null,
            clientUri: $payload['client_uri'] ?? null,
            tosUri: $payload['tos_uri'] ?? null,
            policyUri: $payload['policy_uri'] ?? null,
            contacts: $payload['contacts'] ?? null,
            jwksUri: $jwksUri,
            tokenEndpointAuthSigningAlg: $tokenEndpointAuthSigningAlg,
        );
    }

    /**
     * @return list<string>
     */
    private function normalizeCimdGrantTypes(mixed $grantTypes): array
    {
        $this->validateGrantTypeList($grantTypes);

        $supportedGrantTypes = array_values(array_filter(
            OAuthConfiguration::GRANT_TYPES_SUPPORTED,
            static fn(string $supportedGrantType): bool => in_array($supportedGrantType, $grantTypes, true),
        ));

        if (!in_array('authorization_code', $supportedGrantTypes, true)) {
            throw new ClientMetadataValidationException('CIMD documents must support the authorization_code grant type.');
        }

        return $supportedGrantTypes;
    }

    /**
     * @param array<string, mixed> $payload
     * @throws ClientMetadataValidationException
     */
    public function validateAndNormalizeAdminPayload(array $payload): ClientMetadata
    {
        if ($payload !== [] && array_is_list($payload)) {
            throw new ClientMetadataValidationException('Request body must be a JSON object.');
        }

        $this->validateRedirectUris($payload['redirectUris'] ?? null);
        /** @var list<string> $redirectUris */
        $redirectUris = array_values($payload['redirectUris']);

        $allowedScopes = $payload['allowedScopes'] ?? [];
        $this->validateAllowedScopes($allowedScopes);
        /** @var list<string> $allowedScopes */
        $allowedScopes = array_values($allowedScopes);

        $name = $payload['name'] ?? '';
        if (!is_string($name)) {
            throw new ClientMetadataValidationException('The name field must be a string.');
        }

        $tokenEndpointAuthMethod = $payload['tokenEndpointAuthMethod'] ?? OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST;
        if (!is_string($tokenEndpointAuthMethod)) {
            throw new ClientMetadataValidationException('The tokenEndpointAuthMethod field must be a string.');
        }
        if (
            !in_array(
                $tokenEndpointAuthMethod,
                [
                    OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_CLIENT_SECRET_POST,
                    OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_NONE,
                ],
                true,
            )
        ) {
            throw new ClientMetadataValidationException(
                'The tokenEndpointAuthMethod field must be either "client_secret_post" or "none".',
            );
        }

        return new ClientMetadata(
            redirectUris: $redirectUris,
            tokenEndpointAuthMethod: $tokenEndpointAuthMethod,
            grantTypes: OAuthConfiguration::GRANT_TYPES_SUPPORTED,
            responseTypes: OAuthConfiguration::RESPONSE_TYPES_SUPPORTED,
            clientName: $name,
            allowedScopes: $allowedScopes,
        );
    }

    /** @param array<string, mixed> $payload */
    private function validateOptionalMetadata(array $payload): void
    {
        $this->validateOptionalString($payload['client_name'] ?? null, 'client_name');
        $this->validateOptionalString($payload['software_id'] ?? null, 'software_id');
        $this->validateOptionalString($payload['software_version'] ?? null, 'software_version');
        $this->validateOptionalHttpsUri($payload['logo_uri'] ?? null, 'logo_uri');
        $this->validateOptionalHttpsUri($payload['client_uri'] ?? null, 'client_uri');
        $this->validateOptionalHttpsUri($payload['tos_uri'] ?? null, 'tos_uri');
        $this->validateOptionalHttpsUri($payload['policy_uri'] ?? null, 'policy_uri');
        $this->validateContacts($payload['contacts'] ?? null);
    }
}
