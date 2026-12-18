<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA425g2mfx6q9w;

use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionCollection;
use Shopware\Core\Checkout\Order\OrderException;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Swag\PayPal\Checkout\Payment\Method\PUIHandler;
use Swag\PayPal\Checkout\PUI\SalesChannel\AbstractPUIPaymentInstructionsRoute;
use Swag\PayPal\Checkout\PUI\SalesChannel\PUIPaymentInstructionsResponse;

if (class_exists(AbstractPUIPaymentInstructionsRoute::class)) {
    class PaypalPUIPaymentInstructionsRouteDecorator extends AbstractPUIPaymentInstructionsRoute
    {
        /**
         * @param EntityRepository<OrderTransactionCollection> $orderTransactionRepository
         */
        public function __construct(
            private readonly AbstractPUIPaymentInstructionsRoute $inner,
            private readonly EntityRepository $orderTransactionRepository,
        ) {
        }

        public function getDecorated(): AbstractPUIPaymentInstructionsRoute
        {
            return $this->inner;
        }

        public function getPaymentInstructions(string $transactionId, SalesChannelContext $salesChannelContext): PUIPaymentInstructionsResponse
        {
            $customerId = $salesChannelContext->getCustomer()?->getId();
            if ($customerId === null) {
                throw OrderException::customerNotLoggedIn();
            }

            $criteria = (new Criteria([$transactionId]))->addFilter(
                new EqualsFilter('order.orderCustomer.customerId', $customerId),
                new EqualsFilter('order.salesChannelId', $salesChannelContext->getSalesChannelId()),
                new EqualsFilter('paymentMethod.handlerIdentifier', PUIHandler::class),
            );

            if ($this->orderTransactionRepository->searchIds($criteria, $salesChannelContext->getContext())->firstId() === null) {
                throw OrderException::orderTransactionNotFound($transactionId);
            }

            return $this->inner->getPaymentInstructions($transactionId, $salesChannelContext);
        }
    }
} else {
    class PaypalPUIPaymentInstructionsRouteDecorator
    {
    }
}
