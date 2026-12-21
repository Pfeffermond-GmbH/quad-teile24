<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use DateTimeImmutable;

/**
 * Signs with the per-shop HMAC secret that tenant provisioning published to the runtime, which is the
 * only thing that distinguishes this shop from any other caller of a tenant's public URL.
 */
class AgentsRequestSigner
{
    public const MINIMUM_HMAC_SECRET_LENGTH = 32;
    public const SIGNATURE_HEADER = 'X-Pickware-Hmac-SHA256';
    public const TIMESTAMP_HEADER = 'X-Pickware-Timestamp';
    public const SIGNED_URL_HEADER = 'X-Pickware-Signed-Url';

    // The secret is read per request rather than at construction: provisioning mints it in the same process that signs the next call.
    public function __construct(
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
    ) {}

    /**
     * The timestamp is part of the signed string so that the runtime can reject a captured request
     * whose timestamp has left its replay window.
     *
     * @return array<string, string> The complete signature headers the platform verifies the request by
     * @throws AgentsRequestSigningException
     */
    public function signTimestampedRequest(
        string $method,
        string $url,
        string $body,
        DateTimeImmutable $signedAt,
    ): array {
        if (!$this->identityProvider->hasUsableSigningSecret()) {
            throw new AgentsRequestSigningException(sprintf(
                'Requests to the Pickware AI agents platform require an HMAC signing secret with at least %d characters.',
                self::MINIMUM_HMAC_SECRET_LENGTH,
            ));
        }

        $timestamp = (string) $signedAt->getTimestamp();

        return [
            self::SIGNATURE_HEADER => $this->sign(implode("\n", [$method, $url, $timestamp, $body])),
            self::TIMESTAMP_HEADER => $timestamp,
            self::SIGNED_URL_HEADER => $url,
        ];
    }

    private function sign(string $canonicalString): string
    {
        return base64_encode(hash_hmac('sha256', $canonicalString, $this->identityProvider->getSigningSecret(), true));
    }
}
