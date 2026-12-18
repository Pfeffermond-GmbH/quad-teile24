<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Swag\PayPal\Checkout\Payment\Service\TransactionDataService;
use Swag\PayPal\Setting\Service\CredentialsUtilInterface;

if (class_exists(TransactionDataService::class)) {
    class PaypalTransactionDataServiceDecorator extends TransactionDataService
    {
        /**
         * @param EntityRepository<OrderTransactionCollection> $orderTransactionRepository
         */
        public function __construct(
            EntityRepository $orderTransactionRepository,
            CredentialsUtilInterface $credentialsUtil,
            private readonly TransactionDataService $inner,
            private readonly PaypalOrderTransactionReservation $reservation,
        ) {
            // The decorator is only registered for the legacy two-argument service definition.
            parent::__construct($orderTransactionRepository, $credentialsUtil);
        }

        public function setOrderId(
            string $orderTransactionId,
            string $paypalOrderId,
            string $partnerAttributionId,
            string $salesChannelId,
            Context $context,
        ): void {
            $this->reservation->reserve($paypalOrderId, $orderTransactionId);

            $this->inner->setOrderId(
                $orderTransactionId,
                $paypalOrderId,
                $partnerAttributionId,
                $salesChannelId,
                $context,
            );
        }
    }
} else {
    class PaypalTransactionDataServiceDecorator
    {
    }
}
