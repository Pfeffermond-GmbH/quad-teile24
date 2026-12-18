<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAqqj62rqfc3fh;

use Shopware\Core\Content\Flow\Dispatching\Storer\CustomAppStorer;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[Package('after-sales')]
class CustomAppReservedKeysFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-qqj6-2rqf-c3fh';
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
        $container->getDefinition(CustomAppStorer::class)
            ->setClass(PatchedCustomAppStorer::class);
    }
}
