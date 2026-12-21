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

use RuntimeException;

class JwksProvider
{
    private const REFRESH_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly JwksFetcher $fetcher,
        private readonly JwksCache $cache,
    ) {}

    public function get(string $url): JwksDocument
    {
        $cached = $this->cache->get($url);
        if ($cached !== null) {
            return $cached;
        }
        if (!$this->cache->tryAcquireRefreshSlot($url, self::REFRESH_COOLDOWN_SECONDS)) {
            throw new RuntimeException('JWKS fetch throttled.');
        }

        $document = $this->fetcher->fetch($url);
        $this->cache->set($url, $document);

        return $document;
    }

    public function refresh(string $url): JwksDocument
    {
        $document = $this->fetcher->fetch($url);
        $this->cache->set($url, $document);

        return $document;
    }

    public function refreshIfNotRecentlyRefreshed(string $url): JwksDocument
    {
        if (!$this->cache->tryAcquireRefreshSlot($url, self::REFRESH_COOLDOWN_SECONDS)) {
            $cached = $this->cache->get($url);
            if ($cached !== null) {
                return $cached;
            }

            throw new RuntimeException('JWKS refresh throttled.');
        }

        return $this->refresh($url);
    }
}
