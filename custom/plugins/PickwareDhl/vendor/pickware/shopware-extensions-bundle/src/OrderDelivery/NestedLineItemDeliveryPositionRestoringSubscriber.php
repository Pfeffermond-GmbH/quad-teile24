<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\OrderDelivery;

use Shopware\Core\Checkout\Cart\Delivery\Struct\DeliveryPosition;
use Shopware\Core\Checkout\Cart\Order\IdStruct;
use Shopware\Core\Checkout\Cart\Order\OrderConvertedEvent;
use Shopware\Core\Checkout\Cart\Order\OrderConverter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class NestedLineItemDeliveryPositionRestoringSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [OrderConvertedEvent::class => 'restoreDeliveryPositionsOfNestedLineItems'];
    }

    /**
     * Shopware's OrderConverter only finds top-level line items, so it drops the positions of nested ones and the shipping costs lose their tax.
     */
    public function restoreDeliveryPositionsOfNestedLineItems(OrderConvertedEvent $event): void
    {
        $cart = $event->getConvertedCart();
        $lineItemsByIdentifier = [];
        foreach ($cart->getLineItems()->getFlat() as $lineItem) {
            $lineItemsByIdentifier[$lineItem->getId()] = $lineItem;
        }

        $orderDeliveries = $event->getOrder()->getDeliveries();
        foreach ($cart->getDeliveries() as $cartDelivery) {
            $orderDeliveryId = $cartDelivery->getExtensionOfType(OrderConverter::ORIGINAL_ID, IdStruct::class)?->getId();
            $orderDelivery = $orderDeliveryId !== null ? $orderDeliveries?->get($orderDeliveryId) : null;
            foreach ($orderDelivery?->getPositions() ?? [] as $orderDeliveryPosition) {
                $identifier = $orderDeliveryPosition->getOrderLineItem()?->getIdentifier();
                $price = $orderDeliveryPosition->getPrice();
                if (
                    $identifier === null
                    || $price === null
                    || !isset($lineItemsByIdentifier[$identifier])
                    || $cartDelivery->getPositions()->has($identifier)
                ) {
                    continue;
                }

                $cartDeliveryPosition = new DeliveryPosition(
                    $identifier,
                    $lineItemsByIdentifier[$identifier],
                    $price->getQuantity(),
                    $price,
                    $cartDelivery->getDeliveryDate(),
                );
                $cartDeliveryPosition->addExtension(OrderConverter::ORIGINAL_ID, new IdStruct($orderDeliveryPosition->getId()));
                $cartDelivery->getPositions()->add($cartDeliveryPosition);
            }
        }
    }
}
