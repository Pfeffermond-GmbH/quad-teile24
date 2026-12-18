<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxrcfc96gq5hr;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\CustomEntity\Schema\SchemaUpdater;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[Package('framework')]
class CustomEntityIdentifierValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-xrcf-c96g-q5hr';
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
        $container->getDefinition(SchemaUpdater::class)
            ->setClass(PatchedSchemaUpdater::class);
    }
}
