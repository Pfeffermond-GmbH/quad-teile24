<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration\Processor;

use Pickware\ShippingBundle\ParcelHydration\OrderLineItemParcelMapping;

class FilterOrderLineItemQuantitiesProcessor implements ParcelItemsProcessor
{
    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return OrderLineItemParcelMapping[]
     */
    public function process(array $items, ProcessorContext $processorContext): array
    {
        $orderLineItemQuantities = $processorContext->getConfig()->getOrderLineItemQuantities();

        if ($orderLineItemQuantities === null) {
            return $items;
        }

        $result = [];
        foreach ($items as $item) {
            $orderLineItemId = $item->getOrderLineItem()->getId();
            if (!array_key_exists($orderLineItemId, $orderLineItemQuantities)) {
                continue;
            }

            $item->getParcelItem()?->setQuantity($orderLineItemQuantities[$orderLineItemId]);

            $result[] = $item;
        }

        return $result;
    }
}
