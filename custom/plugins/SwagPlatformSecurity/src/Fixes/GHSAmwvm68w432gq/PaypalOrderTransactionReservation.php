<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;

class PaypalOrderTransactionReservation
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $clock,
    ) {
    }

    public function reserve(string $paypalOrderId, string $transactionId): void
    {
        try {
            $now = $this->clock->now()->format(Defaults::STORAGE_DATE_TIME_FORMAT);
            $this->connection->insert('swag_paypal_order_transactions', [
                'order_transaction_id' => Uuid::fromHexToBytes($transactionId),
                'order_transaction_version_id' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
                'paypal_order_id' => $paypalOrderId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            $usedByAnotherTransaction = $this->connection->fetchOne(
                'SELECT 1 FROM swag_paypal_order_transactions
                 WHERE paypal_order_id = :paypalOrderId
                 AND order_transaction_id != :transactionId',
                [
                    'paypalOrderId' => $paypalOrderId,
                    'transactionId' => Uuid::fromHexToBytes($transactionId),
                ],
            );

            if ($usedByAnotherTransaction) {
                throw new PaypalOrderAlreadyUsedException();
            }
        }
    }
}
