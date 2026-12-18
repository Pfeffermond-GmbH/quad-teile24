<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAv7mf35jvxq23;

use Shopware\Core\Framework\JWT\Struct\JWKCollection;
use Swag\PayPal\AgenticCommerce\Security\AbstractPayPalJwksProvider;

if (class_exists(AbstractPayPalJwksProvider::class)) {
    class ThrottledPayPalJwksProvider extends AbstractPayPalJwksProvider
    {
        public function __construct(
            private readonly AbstractPayPalJwksProvider $decorated,
            private readonly PayPalJwksRefreshThrottle $refreshThrottle,
        ) {
        }

        public function getJwks(bool $refresh = false): JWKCollection
        {
            return $this->decorated->getJwks($refresh && $this->refreshThrottle->isRefreshAllowed());
        }
    }
} else {
    class ThrottledPayPalJwksProvider
    {
    }
}
