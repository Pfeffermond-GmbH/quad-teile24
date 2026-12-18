<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Plugin\Util\AssetService;

/**
 * Used on Shopware 6.7 versions before AssetService moved to Shopware\Core\Framework\Adapter\Asset\AssetService.
 *
 * @internal
 */
#[Package('framework')]
class LegacyAssetServiceDecorator extends AssetService
{
    use AssetServiceDecoratorBehaviour;

    public function __construct(
        private readonly AssetService $inner,
        private readonly AppAssetDirectoryGuard $guard,
    ) {
        // All public parent behavior is delegated to the original service.
    }
}
