<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAv7mf35jvxq23;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractPayPalSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('checkout')]
class PayPalAgenticCommerceJwksFix extends AbstractPayPalSecurityFix
{
    public const PAYPAL_JWKS_PROVIDER = 'Swag\\PayPal\\AgenticCommerce\\Security\\AbstractPayPalJwksProvider';
    public const PAYPAL_CONTEXT_RESOLVER = 'Swag\\PayPal\\AgenticCommerce\\Routing\\AgentRequestContextResolver';

    public static function getTicket(): string
    {
        return 'GHSA-v7mf-35jv-xq23';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.8.0.0';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->setDefinition(PayPalJwksRefreshThrottle::class, new Definition(PayPalJwksRefreshThrottle::class, [
            new Reference('cache.app'),
            new Reference('clock'),
        ]));

        // the decorators are removed, if SwagPayPal is inactive or a version without Agentic Commerce is installed
        $innerJwksProvider = self::PAYPAL_JWKS_PROVIDER . '.inner';
        $jwksProvider = new Definition(ThrottledPayPalJwksProvider::class, [
            new Reference($innerJwksProvider),
            new Reference(PayPalJwksRefreshThrottle::class),
        ]);
        $jwksProvider->setDecoratedService(self::PAYPAL_JWKS_PROVIDER, $innerJwksProvider, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE);
        $container->setDefinition(ThrottledPayPalJwksProvider::class, $jwksProvider);

        $innerContextResolver = self::PAYPAL_CONTEXT_RESOLVER . '.inner';
        $contextResolver = new Definition(AgentSalesChannelGuardResolver::class, [
            new Reference($innerContextResolver),
            new Reference('product_export.repository'),
        ]);
        $contextResolver->setDecoratedService(self::PAYPAL_CONTEXT_RESOLVER, $innerContextResolver, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE);
        $container->setDefinition(AgentSalesChannelGuardResolver::class, $contextResolver);
    }
}
