<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Adapter\Asset\AssetService;
use Shopware\Core\Framework\App\ActiveAppsLoader;
use Shopware\Core\Framework\App\AppArchiveValidator;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Plugin\KernelPluginLoader\KernelPluginLoader;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Apps publish assets only to their own asset directory below public/bundles.
 *
 * @internal
 */
#[Package('framework')]
class AppAssetDirectoryFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-8ww6-g4h3-jmqr';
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
        $container->setDefinition(AppAssetDirectoryGuard::class, (new Definition(AppAssetDirectoryGuard::class))
            ->setArguments([
                new Reference('kernel'),
                new Reference(KernelPluginLoader::class),
                new Reference(Connection::class),
                new Reference(SourceResolver::class),
                new Reference('logger'),
                new Reference(ActiveAppsLoader::class),
                '%kernel.plugin_dir%',
                '%kernel.project_dir%',
            ])
            ->addTag('swag.security.fix', ['ticket' => self::class]));

        $legacyAssetService = 'Shopware\Core\Framework\Plugin\Util\AssetService';

        if ($container->hasDefinition(AssetService::class)) {
            $container->setDefinition(AssetServiceDecorator::class, (new Definition(AssetServiceDecorator::class))
                ->setDecoratedService(AssetService::class)
                ->setArguments([
                    new Reference(AssetServiceDecorator::class . '.inner'),
                    new Reference(AppAssetDirectoryGuard::class),
                ])
                ->addTag('swag.security.fix', ['ticket' => self::class]));
        } elseif ($container->hasDefinition($legacyAssetService)) {
            $container->setDefinition(LegacyAssetServiceDecorator::class, (new Definition(LegacyAssetServiceDecorator::class))
                ->setDecoratedService($legacyAssetService)
                ->setArguments([
                    new Reference(LegacyAssetServiceDecorator::class . '.inner'),
                    new Reference(AppAssetDirectoryGuard::class),
                ])
                ->addTag('swag.security.fix', ['ticket' => self::class]));
        }

        if ($container->hasDefinition(AppArchiveValidator::class)) {
            $container->getDefinition(AppArchiveValidator::class)
                ->setClass(BackslashSafeAppArchiveValidator::class);
        }
    }
}
