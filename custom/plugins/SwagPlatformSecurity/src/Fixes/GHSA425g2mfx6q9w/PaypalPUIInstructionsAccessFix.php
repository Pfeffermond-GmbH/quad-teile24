<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA425g2mfx6q9w;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractPayPalSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('checkout')]
class PaypalPUIInstructionsAccessFix extends AbstractPayPalSecurityFix
{
    private const ROUTE_SERVICE_ID = 'Swag\\PayPal\\Checkout\\PUI\\SalesChannel\\PUIPaymentInstructionsRoute';

    private const FETCH_SERVICE_ID = 'Swag\\PayPal\\Checkout\\PUI\\Service\\PUIInstructionsFetchService';

    public static function getTicket(): string
    {
        return 'GHSA-425g-2mfx-6q9w';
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
        $innerServiceId = self::ROUTE_SERVICE_ID . '.inner';
        $decorator = new Definition(PaypalPUIPaymentInstructionsRouteDecorator::class, [
            new Reference($innerServiceId),
            new Reference('order_transaction.repository'),
        ]);
        $decorator->setPublic(true);
        // the decorator is removed, if SwagPayPal is inactive
        $decorator->setDecoratedService(self::ROUTE_SERVICE_ID, $innerServiceId, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE);
        $container->setDefinition(PaypalPUIPaymentInstructionsRouteDecorator::class, $decorator);

        $innerFetchServiceId = self::FETCH_SERVICE_ID . '.inner';
        $fetchDecorator = new Definition(PaypalPUIInstructionsFetchServiceDecorator::class, [
            new Reference($innerFetchServiceId),
            new Reference('Swag\\PayPal\\RestApi\\V2\\Resource\\OrderResource'),
        ]);
        $fetchDecorator->setPublic(true);
        // the decorator is removed, if SwagPayPal is inactive
        $fetchDecorator->setDecoratedService(self::FETCH_SERVICE_ID, $innerFetchServiceId, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE);
        $container->setDefinition(PaypalPUIInstructionsFetchServiceDecorator::class, $fetchDecorator);
    }
}
