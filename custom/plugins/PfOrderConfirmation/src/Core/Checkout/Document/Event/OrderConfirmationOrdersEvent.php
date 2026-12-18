<?php declare(strict_types=1);

namespace Pf\OrderConfirmation\Core\Checkout\Document\Event;

use Shopware\Core\Checkout\Document\Struct\DocumentGenerateOperation;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Framework\Context;
use Symfony\Contracts\EventDispatcher\Event;

class OrderConfirmationOrdersEvent extends Event
{
    public function __construct(
        private readonly OrderCollection $orders,
        private readonly Context $context,
        private readonly array $operations
    ) {
    }

    public function getOrders(): OrderCollection
    {
        return $this->orders;
    }

    public function getContext(): Context
    {
        return $this->context;
    }

    public function getOperations(): array
    {
        return $this->operations;
    }
}
