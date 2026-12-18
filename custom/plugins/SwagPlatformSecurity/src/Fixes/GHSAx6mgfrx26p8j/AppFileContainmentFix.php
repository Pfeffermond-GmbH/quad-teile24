<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAx6mgfrx26p8j;

use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The core reads every App file, e.g. the App icon, through the filesystem of the source resolver.
 * Its paths come from the manifest and could point outside of the App, see ContainedFilesystem.
 */
#[Package('framework')]
class AppFileContainmentFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-x6mg-frx2-6p8j';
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
        $container->getDefinition(SourceResolver::class)
            ->setClass(ContainedSourceResolver::class);
    }
}
