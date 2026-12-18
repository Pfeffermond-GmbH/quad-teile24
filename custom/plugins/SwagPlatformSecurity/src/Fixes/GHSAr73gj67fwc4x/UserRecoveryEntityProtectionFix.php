<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr73gj67fwc4x;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @internal
 */
#[Package('framework')]
class UserRecoveryEntityProtectionFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-r73g-j67f-wc4x';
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
        $container->register(self::class . '.extension', UserRecoveryExtension::class)
            ->setPublic(true)
            ->addTag('shopware.entity.extension');
    }
}
