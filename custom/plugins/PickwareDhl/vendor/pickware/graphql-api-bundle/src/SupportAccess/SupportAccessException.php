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

use DateTimeInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Throwable;

/**
 * Every rejection reason of a Pickware support grant, surfaced to the redeeming admin as HTTP 400.
 */
#[Exclude]
final class SupportAccessException extends RuntimeException
{
    public static function malformedGrant(?Throwable $previous = null): self
    {
        return new self('The support grant is malformed.', previous: $previous);
    }

    public static function untrustedSignature(): self
    {
        return new self('The support grant is not signed by Pickware.');
    }

    public static function unsupportedSigningAlgorithm(string $algorithm): self
    {
        return new self(sprintf('A support grant must be signed with EdDSA, not with %s.', $algorithm));
    }

    public static function unexpectedIssuer(string $issuer): self
    {
        return new self(sprintf('The support grant was issued by %s, not by Pickware.', $issuer));
    }

    public static function unknownAccessLevel(string $accessLevel): self
    {
        return new self(sprintf('A support grant must grant "read" or "write" access, not %s.', $accessLevel));
    }

    public static function expiredGrant(DateTimeInterface $expiresAt): self
    {
        return new self(sprintf('The support grant expired at %s.', $expiresAt->format(DATE_ATOM)));
    }

    public static function validityExceedsMaximum(int $maximumDays): self
    {
        return new self(sprintf('A support grant must not be valid for more than %d days.', $maximumDays));
    }

    public static function issuedForDifferentShop(string $grantedShopUrl): self
    {
        return new self(sprintf('The support grant was issued for "%s", not for this shop.', $grantedShopUrl));
    }

    public static function shopUrlNotConfigured(): self
    {
        return new self('Support grants cannot be verified because APP_URL is not an absolute URL with a host.');
    }

    public static function grantAlreadyRedeemed(string $grantId, ?Throwable $previous = null): self
    {
        return new self(
            sprintf('The support grant "%s" has already been redeemed in this shop.', $grantId),
            previous: $previous,
        );
    }

    public static function emptyAccessScopeCatalog(): self
    {
        return new self('This shop has no GraphQL access scopes a support token could be granted.');
    }
}
