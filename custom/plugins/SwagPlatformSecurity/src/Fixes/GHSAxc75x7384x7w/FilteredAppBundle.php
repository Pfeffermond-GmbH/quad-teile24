<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Lightweight Bundle wrapper pointing at a temporary directory with pre-filtered
 * app public assets so AssetService::copyAssets() runs its native manifest and sync logic.
 *
 * @internal
 */
#[Package('framework')]
class FilteredAppBundle extends Bundle
{
    public function __construct(string $appName, string $stagingPath)
    {
        $this->name = $appName;
        $this->path = $stagingPath;
    }
}
