<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmch6932v3cm8;

use Shopware\Core\Content\Newsletter\SalesChannel\AbstractNewsletterSubscribeRoute;
use Shopware\Core\Content\Newsletter\SalesChannel\NewsletterSubscribeRoute;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('after-sales')]
class NewsletterDoiBypassFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-mch6-932v-3cm8';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.14.1';
    }

    /**
     * The signature of the decorated route differs across the supported Shopware versions:
     *
     * - <6.7.9 - `subscribe(): NoContentResponse`
     * - from 6.7.9 - `subscribeWithResponse(): StoreApiResponse`
     *
     * A single decorator cannot satisfy both, so the matching one is registered here instead of statically.
     */
    public static function buildContainer(ContainerBuilder $container): void
    {
        $class = method_exists(AbstractNewsletterSubscribeRoute::class, 'subscribeWithResponse')
            ? NewsletterSubscribeRouteResponseDecorator::class // from 6.7.9
            : NewsletterSubscribeRouteDecorator::class; // <6.7.9

        $definition = new Definition($class, [
            new Reference($class . '.inner'),
            new Reference(SystemConfigService::class),
        ]);

        $definition->setDecoratedService(NewsletterSubscribeRoute::class, null, 3000);
        $definition->setPublic(true);

        $container->setDefinition($class, $definition);
    }
}
