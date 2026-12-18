<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Plugin\Util\AssetService;

/**
 * Legacy AssetService subclass used on Shopware 6.7 versions before AssetService moved
 * to Shopware\Core\Framework\Adapter\Asset\AssetService.
 *
 * @internal
 */
#[Package('framework')]
class PatchedLegacyAssetService extends AssetService
{
    use AppAssetServiceFilterTrait;
}
