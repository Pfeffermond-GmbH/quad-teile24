<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Filesystem;
use Shopware\Core\Kernel;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfiguration;
use Shopware\Storefront\Theme\ThemeFilesystemResolver;

/**
 * Ensures app provenance takes precedence over bundles sharing the same name and serves
 * staged script filesystems when ThemeCompiler compiles an app with filtered scripts.
 *
 * @internal
 */
#[Package('framework')]
class PatchedThemeFilesystemResolver extends ThemeFilesystemResolver
{
    private ?SourceResolver $appSourceResolver = null;

    private ?Kernel $appKernel = null;

    public function setAppProvenanceDependencies(SourceResolver $sourceResolver, Kernel $kernel): void
    {
        $this->appSourceResolver = $sourceResolver;
        $this->appKernel = $kernel;
    }

    public function isApp(StorefrontPluginConfiguration $configuration): bool
    {
        if ($configuration->getExtension(AppProvenanceExtension::NAME) instanceof AppProvenanceExtension) {
            return true;
        }

        if ($this->appKernel === null) {
            return false;
        }

        return !\array_key_exists($configuration->getTechnicalName(), $this->appKernel->getBundles());
    }

    public function getFilesystemForStorefrontConfig(StorefrontPluginConfiguration $configuration): Filesystem
    {
        $extension = $configuration->getExtension(AppProvenanceExtension::NAME);
        if ($extension instanceof AppProvenanceExtension) {
            if ($extension->stagedScriptFilesystem !== null) {
                return $extension->stagedScriptFilesystem;
            }

            if ($this->appSourceResolver !== null) {
                return $this->appSourceResolver->filesystemForAppName($configuration->getTechnicalName());
            }
        }

        return parent::getFilesystemForStorefrontConfig($configuration);
    }
}
