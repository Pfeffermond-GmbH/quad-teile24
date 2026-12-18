<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA23g6m65m5qcg;

use Shopware\Core\Content\Media\Upload\PresignedUrlGeneratorInterface;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('discovery')]
class PresignedMediaUploadAclFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-23g6-m65m-5qcg';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.11.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        // Not in services.php: 6.7.8.0 to 6.7.10.x ship PresignedUrlGeneratorInterface with a different method set,
        // and loading the decorator there is a fatal error. buildContainer() only runs for affected versions.
        $container->setDefinition(PresignedUrlGeneratorDecorator::class, (new Definition(PresignedUrlGeneratorDecorator::class))
            ->setDecoratedService(PresignedUrlGeneratorInterface::class)
            ->setArguments([
                new Reference(PresignedUrlGeneratorDecorator::class . '.inner'),
                new Reference('request_stack'),
            ]));
    }
}
