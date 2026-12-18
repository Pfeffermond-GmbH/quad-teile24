<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8j9c4v95332r;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractPayPalSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('checkout')]
class PaypalOrderIdExpressReuseFix extends AbstractPayPalSecurityFix
{
    private const EXPRESS_CUSTOMER_SERVICE = 'Swag\\PayPal\\Checkout\\ExpressCheckout\\Service\\ExpressCustomerService';

    public static function getTicket(): string
    {
        return 'GHSA-8j9c-4v95-332r';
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
        $innerServiceId = self::EXPRESS_CUSTOMER_SERVICE . '.inner';

        $decorator = new Definition(
            ExpressCustomerServiceDecorator::class,
            [
                new Reference($innerServiceId),
                new Reference('Doctrine\\DBAL\\Connection'),
            ],
        );

        $decorator->setDecoratedService(
            self::EXPRESS_CUSTOMER_SERVICE,
            $innerServiceId,
            5000,
            ContainerInterface::IGNORE_ON_INVALID_REFERENCE,
        );

        $container->setDefinition(ExpressCustomerServiceDecorator::class, $decorator);
    }
}
