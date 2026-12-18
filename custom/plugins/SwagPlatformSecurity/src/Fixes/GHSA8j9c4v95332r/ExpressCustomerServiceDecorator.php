<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8j9c4v95332r;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\PayPalSDK\Struct\ConstantsV2;
use Shopware\PayPalSDK\Struct\V2\Order;
use Swag\PayPal\Checkout\ExpressCheckout\Service\ExpressCustomerService;
use Swag\Security\Fixes\GHSAmwvm68w432gq\PaypalOrderAlreadyUsedException;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (class_exists(ExpressCustomerService::class)) {
    class ExpressCustomerServiceDecorator extends ExpressCustomerService
    {
        public function __construct(
            private readonly ExpressCustomerService $decorated,
            private readonly Connection $connection,
        ) {
        }

        public function loginCustomer(Order $paypalOrder, SalesChannelContext $salesChannelContext, RequestDataBag $data): string
        {
            if ($paypalOrder->getStatus() !== ConstantsV2::ORDER_APPROVED) {
                throw new HttpException(400, \sprintf('The order with the id %s is not approved', $paypalOrder->getId()));
            }

            if ($this->isReserved($paypalOrder->getId())) {
                throw new PaypalOrderAlreadyUsedException();
            }

            // other decorators leave the private properties of SwagPayPal's service uninitialised, so it cannot be bypassed
            if ($this->decorated::class !== ExpressCustomerService::class) {
                return $this->decorated->loginCustomer($paypalOrder, $salesChannelContext, $data);
            }

            // SwagPayPal logs into any guest with the payer's email and account id, so skip that lookup and always register a new guest
            return (fn (): string => $this->registerNewCustomer($paypalOrder, $salesChannelContext, $data))->call($this->decorated);
        }

        private function isReserved(string $paypalOrderId): bool
        {
            return (bool) $this->connection->fetchOne(
                'SELECT 1 FROM swag_paypal_order_transactions WHERE paypal_order_id = :paypalOrderId',
                ['paypalOrderId' => $paypalOrderId],
            );
        }
    }
}
