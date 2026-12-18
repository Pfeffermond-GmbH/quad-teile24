<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr432q883wgvf;

use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class WebhookSensitiveDataFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-r432-q883-wgvf';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.14.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->getDefinition(CustomerDefinition::class)
            ->setClass(PatchedCustomerDefinition::class);
    }
}
