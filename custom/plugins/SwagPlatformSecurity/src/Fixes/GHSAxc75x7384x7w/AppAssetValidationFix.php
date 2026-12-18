<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Adapter\Asset\AssetService;
use Shopware\Core\Framework\Adapter\Cache\CacheInvalidator;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfigurationFactory;
use Shopware\Storefront\Theme\ThemeCompiler;
use Shopware\Storefront\Theme\ThemeFilesystemResolver;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Validates app public and theme assets before publication so permissionless apps
 * cannot publish executable files or web server configuration below the document root.
 *
 * @internal
 */
#[Package('framework')]
class AppAssetValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-xc75-x738-4x7w';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->register(AppAssetFileFilter::class, AppAssetFileFilter::class)
            ->addArgument('%shopware.filesystem.allowed_extensions%');

        $assetDependencies = [
            new Reference(AppAssetFileFilter::class),
            new Reference(SourceResolver::class),
            new Reference('shopware.filesystem.asset'),
            new Reference('shopware.filesystem.private'),
            new Reference(CacheInvalidator::class),
            new Reference('logger'),
            new Reference('parameter_bag'),
        ];

        if ($container->hasDefinition(AssetService::class)) {
            $container->getDefinition(AssetService::class)
                ->setClass(PatchedAssetService::class)
                ->addMethodCall('setAppAssetFilterDependencies', $assetDependencies);
        } elseif ($container->hasDefinition('Shopware\Core\Framework\Plugin\Util\AssetService')) {
            $container->getDefinition('Shopware\Core\Framework\Plugin\Util\AssetService')
                ->setClass(PatchedLegacyAssetService::class)
                ->addMethodCall('setAppAssetFilterDependencies', $assetDependencies);
        }

        if ($container->hasDefinition(StorefrontPluginConfigurationFactory::class)) {
            $container->getDefinition(StorefrontPluginConfigurationFactory::class)
                ->setClass(PatchedStorefrontPluginConfigurationFactory::class);
        }

        if ($container->hasDefinition(ThemeFilesystemResolver::class)) {
            $container->getDefinition(ThemeFilesystemResolver::class)
                ->setClass(PatchedThemeFilesystemResolver::class)
                ->addMethodCall('setAppProvenanceDependencies', [
                    new Reference(SourceResolver::class),
                    new Reference('kernel'),
                ]);
        }

        if ($container->hasDefinition(ThemeCompiler::class)) {
            $container->getDefinition(ThemeCompiler::class)
                ->setClass(PatchedThemeCompiler::class)
                ->addMethodCall('setAppAssetFilterDependencies', [
                    new Reference(AppAssetFileFilter::class),
                    new Reference(ThemeFilesystemResolver::class),
                    new Reference('logger'),
                ]);
        }
    }
}
