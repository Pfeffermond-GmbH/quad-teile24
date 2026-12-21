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

/**
 * When the configured customs value is prioritized, this processor sets the configured customs value of the product for
 * the components of a parent line item (e.g. product sets). It runs after the parent price was distributed, so components
 * without a configured customs value keep their share of the parent price.
 */
class PrioritizeComponentCustomsValuesProcessor implements ParcelItemsProcessor
{
    public function __construct(
        private readonly ProductCustomsValueResolver $productCustomsValueResolver,
    ) {}

    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return OrderLineItemParcelMapping[]
     */
    public function process(array $items, ProcessorContext $processorContext): array
    {
        if (!$processorContext->getCommonShippingConfig()->prioritizeProductCustomsValueForParcelItemCustomsValue()) {
            return $items;
        }

        foreach ($items as $item) {
            $orderLineItem = $item->getOrderLineItem();
            $product = $orderLineItem->getProduct();
            if ($item->getParcelItem() === null || $product === null || $orderLineItem->getParentId() === null) {
                continue;
            }

            $customsValue = $this->productCustomsValueResolver->getConfiguredCustomsValueInOrderCurrency($product, $processorContext);
            if ($customsValue !== null) {
                $item->getParcelItem()->setUnitPrice($customsValue);
            }
        }

        return $items;
    }
}
