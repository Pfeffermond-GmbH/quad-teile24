<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\Framework\Util\Filesystem;

/**
 * Marks a StorefrontPluginConfiguration as originating from an app and optionally
 * carries a temporary filesystem that exposes only publishable script files.
 *
 * @internal
 */
#[Package('framework')]
class AppProvenanceExtension extends Struct
{
    public const NAME = 'swagSecurityAppProvenance';

    public function __construct(
        public ?Filesystem $stagedScriptFilesystem = null,
    ) {
    }
}
