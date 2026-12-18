<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp5892ff83wfw;

use Shopware\Core\Framework\Api\Acl\AclWriteValidator;
use Shopware\Core\Framework\DataAbstractionLayer\VersionManager;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityWriteGatewayInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityWriter;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteCommandExtractor;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\Language\LanguageLoader;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

#[Package('framework')]
class CloneWriteProtectedFieldFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-p589-2ff8-3wfw';
    }

    public static function getAdvisories(): array
    {
        return [
            'GHSA-p589-2ff8-3wfw',
            'GHSA-cxvc-pqr3-g5cq',
        ];
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->register(CloneOverwritePreflight::class)
            ->setArguments([
                new Reference(WriteCommandExtractor::class),
                new Reference(EntityWriteGatewayInterface::class),
                new Reference(LanguageLoader::class),
                new Reference(AclWriteValidator::class),
            ]);

        $container->getDefinition(VersionManager::class)
            ->setClass(PreflightVersionManager::class)
            ->addMethodCall('setCloneOverwritePreflight', [new Reference(CloneOverwritePreflight::class)]);
        $container->getDefinition(EntityWriter::class)
            ->setClass(PreflightEntityWriter::class)
            ->addMethodCall('setCloneOverwritePreflight', [new Reference(CloneOverwritePreflight::class)]);
    }
}
