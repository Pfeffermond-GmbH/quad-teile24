<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ClientIdMetadataDocument;

use Pickware\OAuthBundle\Client\ClientMetadata;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class CimdMetadataDocument
{
    private bool $fromCache = false;
    private ?string $previousFetch = null;

    public function __construct(
        public readonly string $url,
        public readonly ClientMetadata $metadata,
        // SHA-256 hex digest of the raw response body, used to detect material updates between fetches.
        public readonly string $bodyHash,
        public readonly int $ttlSeconds,
    ) {}

    public function asCacheHit(): self
    {
        $cached = clone $this;
        $cached->fromCache = true;

        return $cached;
    }

    public function isFromCache(): bool
    {
        return $this->fromCache;
    }

    public function withPreviousFetch(?string $lastFetchedAt): self
    {
        $document = clone $this;
        $document->previousFetch = $lastFetchedAt;

        return $document;
    }

    public function getPreviousFetch(): ?string
    {
        return $this->previousFetch;
    }
}
