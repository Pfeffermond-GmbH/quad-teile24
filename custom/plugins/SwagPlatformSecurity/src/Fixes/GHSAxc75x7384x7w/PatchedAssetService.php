<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Adapter\Asset\AssetService;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class PatchedAssetService extends AssetService
{
    use AppAssetServiceFilterTrait;
}
