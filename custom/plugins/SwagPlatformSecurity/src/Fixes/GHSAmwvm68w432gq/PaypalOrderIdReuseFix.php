<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Shopware\Core\Framework\Log\Package;
use Swag\PayPal\Checkout\Payment\Service\OrderTransactionService;
use Swag\Security\Components\AbstractPayPalSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('checkout')]
class PaypalOrderIdReuseFix extends AbstractPayPalSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-mwvm-68w4-32gq';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.8.0.0';
    }

    public static function isValidForVersion(string $version): bool
    {
        // the fix added the OrderTransactionService to SwagPayPal 8.12.1, 9.13.1 and 10.8.1, the security advisories were only added later
        return parent::isValidForVersion($version) && !\class_exists(OrderTransactionService::class);
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->setDefinition(PaypalOrderTransactionReservation::class, new Definition(
            PaypalOrderTransactionReservation::class,
            [
                new Reference('Doctrine\\DBAL\\Connection'),
                new Reference('clock'),
            ],
        ));

        $transactionDataServiceId = 'Swag\\PayPal\\Checkout\\Payment\\Service\\TransactionDataService';
        if ($container->hasDefinition($transactionDataServiceId)
            && \count($container->getDefinition($transactionDataServiceId)->getArguments()) === 2
        ) {
            $innerServiceId = $transactionDataServiceId . '.inner';
            $decorator = new Definition(PaypalTransactionDataServiceDecorator::class, [
                new Reference('order_transaction.repository'),
                new Reference('Swag\\PayPal\\Setting\\Service\\CredentialsUtil'),
                new Reference($innerServiceId),
                new Reference(PaypalOrderTransactionReservation::class),
            ]);
            $decorator->setDecoratedService($transactionDataServiceId, $innerServiceId);
            $container->setDefinition(PaypalTransactionDataServiceDecorator::class, $decorator);
        }

        $task = new Definition(PaypalOrderTransactionsCleanupTask::class);
        $task->addTag('shopware.scheduled.task');
        $container->setDefinition(PaypalOrderTransactionsCleanupTask::class, $task);

        $handler = new Definition(PaypalOrderTransactionsCleanupTaskHandler::class, [
            new Reference('scheduled_task.repository'),
            new Reference('Doctrine\\DBAL\\Connection'),
            new Reference('clock'),
            new Reference('logger'),
        ]);
        $handler->addTag('messenger.message_handler');
        $container->setDefinition(PaypalOrderTransactionsCleanupTaskHandler::class, $handler);
    }
}
