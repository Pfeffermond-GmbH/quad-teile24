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

use DateTimeImmutable;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use InvalidArgumentException;
use League\OAuth2\Server\Exception\OAuthServerException;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\OAuth\OAuthConfiguration;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Psr\Http\Message\ServerRequestInterface;
use stdClass;
use Throwable;

class PrivateKeyJwtClientAuthenticator
{
    public const ASSERTION_TYPE = 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer';
    private const MAX_ASSERTION_LIFETIME_SECONDS = 300;
    private const CLOCK_SKEW_SECONDS = 60;
    private const MIN_RSA_MODULUS_BITS = 2048;

    public function __construct(
        private readonly JwksProvider $jwksProvider,
        private readonly ClientAssertionJtiRepository $jtiRepository,
        private readonly PickwareOAuthUrls $urls,
    ) {}

    public function extractUnverifiedIssuer(string $assertion): ?string
    {
        $payload = $this->extractUnverifiedPayload($assertion);

        return is_string($payload->iss ?? null) && $payload->iss !== '' ? $payload->iss : null;
    }

    /** @throws OAuthServerException */
    public function authenticate(PickwareOAuthClientEntity $client, ServerRequestInterface $request): void
    {
        $body = (array) $request->getParsedBody();

        if (($body['client_assertion_type'] ?? null) !== self::ASSERTION_TYPE) {
            throw OAuthServerException::invalidClient($request);
        }
        if ($request->hasHeader('Authorization')) {
            throw OAuthServerException::invalidClient($request);
        }
        if (isset($body['client_secret']) && $body['client_secret'] !== '') {
            throw OAuthServerException::invalidClient($request);
        }
        if (!is_string($body['client_assertion'] ?? null) || $body['client_assertion'] === '') {
            throw OAuthServerException::invalidClient($request);
        }

        $jwksUri = $client->getJwksUri();
        if ($jwksUri === null) {
            throw OAuthServerException::invalidClient($request);
        }

        $clientAssertion = $body['client_assertion'];
        $kid = null;
        try {
            $header = $this->decodeHeader($clientAssertion);
            $kid = is_string($header->kid ?? null) ? $header->kid : null;
            $this->validateHeader($client, $header, $request);
            $unverifiedPayload = $this->extractUnverifiedPayload($clientAssertion);
            if ($unverifiedPayload === null) {
                throw OAuthServerException::invalidClient($request);
            }
            $this->validatePayload($client, $unverifiedPayload, $request);
        } catch (Throwable) {
            throw OAuthServerException::invalidClient($request);
        }

        try {
            $jwks = $this->jwksProvider->get($jwksUri);
        } catch (Throwable) {
            throw OAuthServerException::invalidClient($request);
        }

        try {
            $payload = $this->decodeAndVerifyAssertion($clientAssertion, $kid, $jwks);
        } catch (Throwable) {
            if (!$this->shouldRefreshJwksAfterVerificationFailure($jwks, $kid)) {
                throw OAuthServerException::invalidClient($request);
            }

            try {
                $payload = $this->decodeAndVerifyAssertion($clientAssertion, $kid, $this->jwksProvider->refreshIfNotRecentlyRefreshed($jwksUri));
            } catch (Throwable) {
                throw OAuthServerException::invalidClient($request);
            }
        }

        $expiresAt = $this->validatePayload($client, $payload, $request);

        /** @var string $jti */
        $jti = $payload->jti;
        if (!$this->jtiRepository->storeOnce($client->getId(), $jti, $expiresAt)) {
            throw OAuthServerException::invalidClient($request);
        }
    }

    /**
     * @throws OAuthServerException
     */
    private function validateHeader(PickwareOAuthClientEntity $client, stdClass $header, ServerRequestInterface $request): void
    {
        $expectedAlg = $client->getTokenEndpointAuthSigningAlg();
        if ($expectedAlg === null) {
            throw OAuthServerException::invalidClient($request);
        }
        if (($header->alg ?? null) !== $expectedAlg) {
            throw OAuthServerException::invalidClient($request);
        }
    }

    private function validatePayload(
        PickwareOAuthClientEntity $client,
        stdClass $payload,
        ServerRequestInterface $request,
    ): DateTimeImmutable {
        $clientId = $client->getClientId();
        if (($payload->iss ?? null) !== $clientId || ($payload->sub ?? null) !== $clientId) {
            throw OAuthServerException::invalidClient($request);
        }
        if (!is_string($payload->jti ?? null) || $payload->jti === '') {
            throw OAuthServerException::invalidClient($request);
        }
        if (!$this->audienceContainsTokenEndpoint($payload->aud ?? null)) {
            throw OAuthServerException::invalidClient($request);
        }
        if (!is_int($payload->exp ?? null)) {
            throw OAuthServerException::invalidClient($request);
        }

        $now = time();
        if ($payload->exp <= $now - self::CLOCK_SKEW_SECONDS) {
            throw OAuthServerException::invalidClient($request);
        }
        if ($payload->exp > $now + self::MAX_ASSERTION_LIFETIME_SECONDS) {
            throw OAuthServerException::invalidClient($request);
        }
        if (isset($payload->nbf) && (!is_int($payload->nbf) || $payload->nbf > $now + self::CLOCK_SKEW_SECONDS)) {
            throw OAuthServerException::invalidClient($request);
        }
        if (isset($payload->iat) && (!is_int($payload->iat) || $payload->iat > $now + self::CLOCK_SKEW_SECONDS)) {
            throw OAuthServerException::invalidClient($request);
        }

        return new DateTimeImmutable('@' . ($payload->exp + self::CLOCK_SKEW_SECONDS));
    }

    private function audienceContainsTokenEndpoint(mixed $audience): bool
    {
        if (is_string($audience)) {
            return $audience === $this->urls->getTokenUrl();
        }
        if (!is_array($audience)) {
            return false;
        }

        return in_array($this->urls->getTokenUrl(), $audience, true);
    }

    private function decodeAndVerifyAssertion(string $assertion, ?string $kid, JwksDocument $jwks): stdClass
    {
        $keys = JWK::parseKeySet(
            $this->filterJwks($jwks, $kid),
            OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_RS256,
        );

        $previousLeeway = JWT::$leeway;
        try {
            JWT::$leeway = self::CLOCK_SKEW_SECONDS;

            if ($kid !== null) {
                return JWT::decode($assertion, $keys);
            }

            $lastThrowable = null;
            foreach ($keys as $key) {
                try {
                    return JWT::decode($assertion, $key);
                } catch (Throwable $throwable) {
                    $lastThrowable = $throwable;
                }
            }

            throw $lastThrowable ?? new InvalidArgumentException('No supported JWKS key.');
        } finally {
            JWT::$leeway = $previousLeeway;
        }
    }

    private function decodeHeader(string $assertion): stdClass
    {
        $parts = explode('.', $assertion);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Invalid client assertion.');
        }
        $header = JWT::jsonDecode(JWT::urlsafeB64Decode($parts[0]));
        if (!$header instanceof stdClass) {
            throw new InvalidArgumentException('Invalid client assertion header.');
        }

        return $header;
    }

    private function extractUnverifiedPayload(string $assertion): ?stdClass
    {
        $parts = explode('.', $assertion);
        if (count($parts) !== 3) {
            return null;
        }

        try {
            $payload = JWT::jsonDecode(JWT::urlsafeB64Decode($parts[1]));
        } catch (Throwable) {
            return null;
        }

        return $payload instanceof stdClass ? $payload : null;
    }

    /**
     * @return array{keys: list<array<string, mixed>>}
     */
    private function filterJwks(JwksDocument $jwks, ?string $kid): array
    {
        $keys = [];
        foreach ($jwks->payload['keys'] as $jwk) {
            if ($kid !== null && ($jwk['kid'] ?? null) !== $kid) {
                continue;
            }
            if (!$this->isSupportedJwk($jwk)) {
                continue;
            }
            $keys[] = $jwk;
        }

        return ['keys' => $keys];
    }

    private function shouldRefreshJwksAfterVerificationFailure(JwksDocument $jwks, ?string $kid): bool
    {
        if ($kid === null) {
            return $this->filterJwks($jwks, null)['keys'] === [];
        }

        return $this->filterJwks($jwks, $kid)['keys'] === [];
    }

    /** @param array<string, mixed> $jwk */
    private function isSupportedJwk(array $jwk): bool
    {
        if (($jwk['kty'] ?? null) !== 'RSA') {
            return false;
        }
        if (isset($jwk['use']) && $jwk['use'] !== 'sig') {
            return false;
        }
        if (isset($jwk['key_ops']) && (!is_array($jwk['key_ops']) || !in_array('verify', $jwk['key_ops'], true))) {
            return false;
        }
        if (isset($jwk['alg']) && $jwk['alg'] !== OAuthConfiguration::TOKEN_ENDPOINT_AUTH_SIGNING_ALG_RS256) {
            return false;
        }
        if (!$this->hasMinimumRsaModulusSize($jwk)) {
            return false;
        }

        return is_string($jwk['n'] ?? null) && is_string($jwk['e'] ?? null);
    }

    /** @param array<string, mixed> $jwk */
    private function hasMinimumRsaModulusSize(array $jwk): bool
    {
        if (!is_string($jwk['n'] ?? null)) {
            return false;
        }
        $modulus = JWT::urlsafeB64Decode($jwk['n']);

        return mb_strlen($modulus, '8bit') * 8 >= self::MIN_RSA_MODULUS_BITS;
    }
}
