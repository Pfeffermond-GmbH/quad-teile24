<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfiguration;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfigurationFactory;

/**
 * Marks configurations created from apps so app provenance is preserved even if a bundle
 * shares the same technical name.
 *
 * @internal
 */
#[Package('framework')]
class PatchedStorefrontPluginConfigurationFactory extends StorefrontPluginConfigurationFactory
{
    public function createFromApp(string $appName, string $appPath): StorefrontPluginConfiguration
    {
        $config = parent::createFromApp($appName, $appPath);
        $config->addExtension(AppProvenanceExtension::NAME, new AppProvenanceExtension());

        return $config;
    }
}
