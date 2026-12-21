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

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class CimdMetadataCache
{
    private const CACHE_KEY_PREFIX = 'pickware_oauth.cimd.';

    public function __construct(
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cachePool,
    ) {}

    public function get(string $url): ?CimdMetadataDocument
    {
        $item = $this->cachePool->getItem(self::cacheKey($url));
        if (!$item->isHit()) {
            return null;
        }
        $value = $item->get();

        return $value instanceof CimdMetadataDocument ? $value : null;
    }

    public function set(string $url, CimdMetadataDocument $document): void
    {
        if ($document->ttlSeconds <= 0) {
            $this->delete($url);

            return;
        }

        $item = $this->cachePool->getItem(self::cacheKey($url));
        $item->set($document);
        // Leave the scheduled task an hour to refresh long-lived documents before token exchanges stop.
        $item->expiresAfter(min($document->ttlSeconds, CimdConfiguration::MAX_CACHE_TTL_SECONDS - 60 * 60));
        $this->cachePool->save($item);
    }

    public function delete(string $url): void
    {
        $this->cachePool->deleteItem(self::cacheKey($url));
    }

    private static function cacheKey(string $url): string
    {
        return self::CACHE_KEY_PREFIX . hash('sha256', $url);
    }
}
