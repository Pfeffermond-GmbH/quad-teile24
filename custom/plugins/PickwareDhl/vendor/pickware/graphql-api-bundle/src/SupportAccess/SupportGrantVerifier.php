<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\SupportAccess;

use DateInterval;
use DateTimeImmutable;
use JsonException;
use LogicException;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Uuid\Uuid;
use SodiumException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Verifies the JSON Web Tokens Pickware issues so support staff can use the GraphQL API on a shop whose license does
 * not include it — see the "Support access" section of this bundle's README for the claims a grant carries.
 */
class SupportGrantVerifier
{
    private const MAXIMUM_VALIDITY_IN_DAYS = 60;
    private const SIGNING_ALGORITHM = 'EdDSA';
    private const TOKEN_TYPE = 'JWT';
    private const ISSUER = 'pickware-business-platform';
    private const TRUSTED_PUBLIC_KEYS = [
        '243c532280eff0de9148f08ba55f735b7b207de68e816b796e8da4064833aff4',
    ];

    /**
     * @param list<string> $trustedPublicKeys Hex-encoded Ed25519 public keys Pickware signs support grants with.
     */
    public function __construct(
        #[Autowire(env: 'APP_URL')]
        private readonly string $appUrl,
        private readonly ClockInterface $clock,
        private readonly array $trustedPublicKeys = self::TRUSTED_PUBLIC_KEYS,
    ) {}

    public function verify(string $encodedGrant): SupportGrant
    {
        $segments = explode('.', $encodedGrant);
        if (count($segments) !== 3) {
            throw SupportAccessException::malformedGrant();
        }

        $this->assertSignedByPickware($segments);

        $grant = $this->parseClaims($this->decodeJsonSegment($segments[1]));
        $this->assertValidityPeriod($grant);
        $this->assertIssuedForThisShop($grant);

        return $grant;
    }

    /**
     * @param list<string> $segments
     */
    private function assertSignedByPickware(array $segments): void
    {
        $header = $this->decodeJsonSegment($segments[0]);
        if (($header['typ'] ?? self::TOKEN_TYPE) !== self::TOKEN_TYPE) {
            throw SupportAccessException::malformedGrant();
        }
        // Pinning the algorithm is what keeps a grant from being re-signed with a symmetric key or with none at all.
        if (($header['alg'] ?? null) !== self::SIGNING_ALGORITHM) {
            throw SupportAccessException::unsupportedSigningAlgorithm(Json::stringify($header['alg'] ?? null));
        }

        $signature = $this->decodeBase64Url($segments[2]);
        $signedMessage = $segments[0] . '.' . $segments[1];
        foreach ($this->trustedPublicKeys as $trustedPublicKey) {
            $publicKey = $this->decodePublicKey($trustedPublicKey);
            try {
                $isSignedByPickware = sodium_crypto_sign_verify_detached($signature, $signedMessage, $publicKey);
            } catch (SodiumException $exception) {
                throw SupportAccessException::malformedGrant($exception);
            }
            if ($isSignedByPickware) {
                return;
            }
        }

        throw SupportAccessException::untrustedSignature();
    }

    private function decodePublicKey(string $trustedPublicKey): string
    {
        if (mb_strlen($trustedPublicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES * 2) {
            throw new LogicException(sprintf(
                'The trusted support grant public key "%s" is not a hex-encoded Ed25519 public key. Fix the key in %s.',
                $trustedPublicKey,
                self::class,
            ));
        }

        try {
            return sodium_hex2bin($trustedPublicKey);
        } catch (SodiumException $exception) {
            throw new LogicException(
                sprintf('The trusted support grant public key "%s" is not valid hex.', $trustedPublicKey),
                previous: $exception,
            );
        }
    }

    private function decodeBase64Url(string $segment): string
    {
        $decoded = base64_decode(strtr($segment, '-_', '+/'), true);
        if ($decoded === false) {
            throw SupportAccessException::malformedGrant();
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonSegment(string $segment): array
    {
        try {
            $decoded = Json::decodeToArray($this->decodeBase64Url($segment));
        } catch (JsonException $exception) {
            throw SupportAccessException::malformedGrant($exception);
        }
        if (!is_array($decoded)) {
            throw SupportAccessException::malformedGrant();
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function parseClaims(array $claims): SupportGrant
    {
        $issuer = $claims['iss'] ?? null;
        if ($issuer !== self::ISSUER) {
            throw SupportAccessException::unexpectedIssuer(Json::stringify($issuer));
        }

        $grantId = $claims['jti'] ?? null;
        $audience = $claims['aud'] ?? null;
        if (!is_string($grantId) || !Uuid::isValid($grantId) || !is_string($audience)) {
            throw SupportAccessException::malformedGrant();
        }

        return new SupportGrant(
            $grantId,
            $audience,
            $this->parseTimestamp($claims['iat'] ?? null),
            $this->parseTimestamp($claims['exp'] ?? null),
            $this->parseAccessLevel($claims),
        );
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function parseAccessLevel(array $claims): AccessLevel
    {
        // Only an absent claim means read, so an explicit null is rejected instead of silently downgraded.
        if (!array_key_exists('access_level', $claims)) {
            return AccessLevel::Read;
        }

        $claim = $claims['access_level'];
        $accessLevel = is_string($claim) ? AccessLevel::tryFrom($claim) : null;
        if ($accessLevel === null) {
            throw SupportAccessException::unknownAccessLevel(Json::stringify($claim));
        }

        return $accessLevel;
    }

    private function parseTimestamp(mixed $claim): DateTimeImmutable
    {
        if (!is_int($claim)) {
            throw SupportAccessException::malformedGrant();
        }

        return (new DateTimeImmutable())->setTimestamp($claim);
    }

    private function assertValidityPeriod(SupportGrant $grant): void
    {
        $maximumValidity = new DateInterval(sprintf('P%dD', self::MAXIMUM_VALIDITY_IN_DAYS));
        $now = $this->clock->now();
        if ($grant->getExpiresAt() <= $now) {
            throw SupportAccessException::expiredGrant($grant->getExpiresAt());
        }
        // Measured from issuance as well as from now, so a grant minted to outlive the ceiling cannot be redeemed
        // late to collect the full window anyway.
        $latestAllowedExpiry = min($grant->getIssuedAt(), $now)->add($maximumValidity);
        if ($grant->getExpiresAt() > $latestAllowedExpiry) {
            throw SupportAccessException::validityExceedsMaximum(self::MAXIMUM_VALIDITY_IN_DAYS);
        }
    }

    private function assertIssuedForThisShop(SupportGrant $grant): void
    {
        $shopHost = parse_url($this->appUrl, PHP_URL_HOST);
        if (!is_string($shopHost)) {
            throw SupportAccessException::shopUrlNotConfigured();
        }

        $grantedHost = parse_url($grant->getShopUrl(), PHP_URL_HOST);
        if (!is_string($grantedHost)) {
            throw SupportAccessException::malformedGrant();
        }
        if (mb_strtolower($grantedHost) !== mb_strtolower($shopHost)) {
            throw SupportAccessException::issuedForDifferentShop($grant->getShopUrl());
        }
    }
}
