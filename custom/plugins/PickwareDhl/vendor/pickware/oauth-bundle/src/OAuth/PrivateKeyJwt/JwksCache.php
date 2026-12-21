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

use Psr\Cache\CacheItemPoolInterface;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class JwksCache
{
    private const CACHE_KEY_PREFIX = 'pickware_oauth.jwks.';
    private const REFRESH_SLOT_CACHE_KEY_PREFIX = 'pickware_oauth.jwks_refresh.';

    public function __construct(
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface&CacheInterface $cachePool,
    ) {}

    public function get(string $url): ?JwksDocument
    {
        $item = $this->cachePool->getItem(self::cacheKey($url));
        if (!$item->isHit()) {
            return null;
        }
        $value = $item->get();

        return $value instanceof JwksDocument ? $value : null;
    }

    public function set(string $url, JwksDocument $document): void
    {
        if ($document->ttlSeconds <= 0) {
            $this->delete($url);

            return;
        }

        $item = $this->cachePool->getItem(self::cacheKey($url));
        $item->set($document);
        $item->expiresAfter($document->ttlSeconds);
        $this->cachePool->save($item);
    }

    public function delete(string $url): void
    {
        $this->cachePool->deleteItem(self::cacheKey($url));
    }

    public function tryAcquireRefreshSlot(string $url, int $cooldownSeconds): bool
    {
        $slotValue = Uuid::fromBytesToHex(random_bytes(16));
        $cachedSlotValue = $this->cachePool->get(
            self::refreshSlotCacheKey($url),
            function(ItemInterface $item) use ($cooldownSeconds, $slotValue): string {
                $item->expiresAfter($cooldownSeconds);

                return $slotValue;
            },
            0,
        );

        return $cachedSlotValue === $slotValue;
    }

    private static function cacheKey(string $url): string
    {
        return self::CACHE_KEY_PREFIX . hash('sha256', $url);
    }

    private static function refreshSlotCacheKey(string $url): string
    {
        return self::REFRESH_SLOT_CACHE_KEY_PREFIX . hash('sha256', $url);
    }
}
