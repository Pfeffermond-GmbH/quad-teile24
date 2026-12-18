<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Shopware\Core\Framework\Adapter\Asset\AssetService;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class AssetServiceDecorator extends AssetService
{
    use AssetServiceDecoratorBehaviour;

    public function __construct(
        private readonly AssetService $inner,
        private readonly AppAssetDirectoryGuard $guard,
    ) {
        // All public parent behavior is delegated to the original service.
    }
}
