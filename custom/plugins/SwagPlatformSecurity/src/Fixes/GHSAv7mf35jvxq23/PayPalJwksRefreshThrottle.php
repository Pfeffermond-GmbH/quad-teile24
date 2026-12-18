<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAv7mf35jvxq23;

use Psr\Clock\ClockInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Limits forced refreshes of PayPal's JWKS, which unauthenticated requests trigger with an unknown key ID
 */
class PayPalJwksRefreshThrottle
{
    // must match the cache key and TTL of SwagPayPal's PayPalJwksProvider
    private const CACHE_KEY = 'swag_paypal.agentic_commerce.jwks';
    private const CACHE_TTL = 3600;
    private const MIN_REFRESH_INTERVAL = 300;

    public function __construct(
        private readonly AdapterInterface $cache,
        private readonly ClockInterface $clock,
    ) {
    }

    public function isRefreshAllowed(): bool
    {
        $item = $this->cache->getItem(self::CACHE_KEY);

        // nothing cached, the regular cache miss fetches the key set anyway
        if (!$item->isHit()) {
            return false;
        }

        $expiry = $item->getMetadata()[ItemInterface::METADATA_EXPIRY] ?? null;

        // without an expiry the age of the key set is unknown, it is still renewed once its TTL expires
        if (!\is_int($expiry) && !\is_float($expiry)) {
            return false;
        }

        $fetchedAt = $expiry - self::CACHE_TTL;

        return (float) $this->clock->now()->format('U.u') - $fetchedAt >= self::MIN_REFRESH_INTERVAL;
    }
}
