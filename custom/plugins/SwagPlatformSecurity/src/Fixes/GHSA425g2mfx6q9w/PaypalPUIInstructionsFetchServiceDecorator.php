<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA425g2mfx6q9w;

use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\PayPalSDK\Struct\V2\Order\PaymentSource\PayUponInvoice;
use Swag\PayPal\Checkout\PUI\Exception\MissingPaymentInstructionsException;
use Swag\PayPal\Checkout\PUI\Service\PUIInstructionsFetchService;
use Swag\PayPal\RestApi\V2\Resource\OrderResource;
use Swag\PayPal\SwagPayPal;

if (class_exists(PUIInstructionsFetchService::class)) {
    #[Package('checkout')]
    class PaypalPUIInstructionsFetchServiceDecorator extends PUIInstructionsFetchService
    {
        /**
         * The parent constructor is not called, as every call is passed to the inner service.
         */
        public function __construct(
            private readonly PUIInstructionsFetchService $inner,
            private readonly OrderResource $orderResource,
        ) {
        }

        public function fetchPUIInstructions(OrderTransactionEntity $transaction, string $salesChannelId, Context $context): PayUponInvoice
        {
            $paypalOrderId = $transaction->getCustomFieldsValue(SwagPayPal::ORDER_TRANSACTION_CUSTOM_FIELDS_PAYPAL_ORDER_ID);

            // the checkout may pass any PayPal order, which must not change the state unless it is a PUI one
            if (!\is_array($transaction->getCustomFieldsValue(SwagPayPal::ORDER_TRANSACTION_CUSTOM_FIELDS_PAYPAL_PUI_INSTRUCTION))
                && \is_string($paypalOrderId)
                && $paypalOrderId !== ''
                && !$this->orderResource->get($paypalOrderId, $salesChannelId)->getPaymentSource()?->getPayUponInvoice()
            ) {
                throw new MissingPaymentInstructionsException($transaction->getId());
            }

            return $this->inner->fetchPUIInstructions($transaction, $salesChannelId, $context);
        }
    }
} else {
    #[Package('checkout')]
    class PaypalPUIInstructionsFetchServiceDecorator
    {
    }
}
