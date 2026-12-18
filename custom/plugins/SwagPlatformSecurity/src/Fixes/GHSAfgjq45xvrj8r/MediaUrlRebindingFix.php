<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfgjq45xvrj8r;

use Shopware\Core\Content\Media\File\FileFetcher;
use Shopware\Core\Content\Media\File\FileService;
use Shopware\Core\Content\Media\File\FileUrlValidatorInterface;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('discovery')]
class MediaUrlRebindingFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-fgjq-45xv-rj8r';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(FileFetcher::class)) {
            return;
        }

        // method call, not constructor arguments: the core signature changed within the affected range
        $definition = $container->getDefinition(FileFetcher::class);
        $definition->setClass(PatchedFileFetcher::class);
        $definition->addMethodCall('configureRebindingFix', [
            // not the media upload alias: that one is a MockHttpClient in the test environment
            new Reference(PinningMediaHttpClient::class . '.fetch'),
            // FileService only exists from 6.6.4.0 on
            $container->has(FileService::class) ? new Reference(FileService::class) : null,
            new Reference(FileUrlValidatorInterface::class),
            '%shopware.media.enable_url_upload_feature%',
            '%shopware.media.enable_url_validation%',
            '%shopware.media.url_upload_max_size%',
        ]);

        // the alias only exists from 6.7.10.1 on, so the external-link decorator cannot live in services.php
        if ($container->has('shopware.media.upload.http_client')) {
            $decorator = new Definition(PinningMediaHttpClient::class, [
                new Reference(PinningMediaHttpClient::class . '.inner'),
                new Reference(TrustedUrlResolver::class),
                '%shopware.media.enable_url_validation%',
            ]);
            $decorator->setDecoratedService('shopware.media.upload.http_client');
            $container->setDefinition(PinningMediaHttpClient::class, $decorator);
        }
    }
}
