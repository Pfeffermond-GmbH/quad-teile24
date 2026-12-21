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

use LogicException;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\ShippingBundle\ParcelHydration\OrderLineItemParcelMapping;
use Pickware\ShippingBundle\ParcelHydration\ParcelItemHydrator;

/**
 * This processor distributes the total price of parent line items (e.g. product sets)
 * proportionally to their child line items. The distribution is based on the product price
 * of each child to reflect a realistic value allocation across the set.
 */
class DistributeParentPricesProcessor implements ParcelItemsProcessor
{
    // Carriers declare customs values in cents.
    private const CUSTOMS_VALUE_DECIMALS = 2;

    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return OrderLineItemParcelMapping[]
     */
    public function process(array $items, ProcessorContext $processorContext): array
    {
        $childrenByParentId = $this->groupChildrenByParentId($items);

        foreach ($childrenByParentId as $parentId => $children) {
            $parent = $this->findItemByOrderLineItemId($items, $parentId);
            $this->distributeParentPrice($parent, $children);
        }

        return $items;
    }

    /**
     * @param OrderLineItemParcelMapping[] $children
     * Distributes parent's price among children proportionally to their product prices,
     * using the largest remainder method so that the rounded customs values add up to the parent's price.
     */
    private function distributeParentPrice(
        OrderLineItemParcelMapping $parent,
        array $children,
    ): void {
        if (empty($children)) {
            return;
        }
        $parentPrice = $parent->getParcelItem()?->getTotalPrice();
        if ($parentPrice === null || $parentPrice->getValue() < 0.001) {
            return;
        }

        // Not every child order line item maps to a parcel item (e.g. the option line items of custom products). Those
        // are not part of the parcel and therefore cannot receive a share of the parent price. They must not take part
        // in the preconditions below either, or a priced or zero-quantity option would block the distribution for its
        // siblings that _are_ in the parcel.
        $childrenInParcel = array_values(array_filter(
            $children,
            fn(OrderLineItemParcelMapping $child): bool => $child->getParcelItem() !== null,
        ));
        if (empty($childrenInParcel)) {
            return;
        }

        // A priced child already has a realistic value, unless it belongs to a product set, which carries the price of the whole set.
        if (
            $parent->getOrderLineItem()->getType() !== ParcelItemHydrator::PRODUCT_SET_TYPE
            && !$this->areAllLineItemPricesNullOrZero($childrenInParcel)
        ) {
            return;
        }

        // Guards the division by the child quantity below.
        if ($this->isAnyLineItemQuantityZero($childrenInParcel)) {
            return;
        }

        // The total children product price may differ from the total price of the parent line item (i.e. in product sets).
        $totalChildrenValue = MoneyValue::sum(
            ...array_map(
                fn(OrderLineItemParcelMapping $child): MoneyValue => $child->getParcelItem()->getTotalPrice() ?? MoneyValue::zero(),
                $childrenInParcel,
            ),
        );

        if ($totalChildrenValue->getValue() <= 0.001) {
            return;
        }

        $minorUnitsPerMajorUnit = 10 ** self::CUSTOMS_VALUE_DECIMALS;
        $exactUnitPricesInMinorUnits = array_map(
            function(OrderLineItemParcelMapping $child) use ($parentPrice, $totalChildrenValue, $minorUnitsPerMajorUnit): float {
                $childTotalShare = MoneyValue::ratio($child->getParcelItem()->getTotalPrice() ?? MoneyValue::zero(), $totalChildrenValue);
                $exactUnitPrice = $parentPrice->getValue() * $childTotalShare / $child->getOrderLineItem()->getQuantity();

                // Cuts off floating point noise, so that e.g. 4.9999999 minor units are not floored to 4.
                return round($exactUnitPrice * $minorUnitsPerMajorUnit, 6);
            },
            $childrenInParcel,
        );
        $unitPricesInMinorUnits = array_map(fn(float $exactUnitPrice): int => (int) floor($exactUnitPrice), $exactUnitPricesInMinorUnits);

        $remainingMinorUnits = (int) round($parentPrice->getValue() * $minorUnitsPerMajorUnit);
        foreach ($childrenInParcel as $index => $child) {
            $remainingMinorUnits -= $unitPricesInMinorUnits[$index] * $child->getOrderLineItem()->getQuantity();
        }

        $indicesByDescendingFraction = array_keys($exactUnitPricesInMinorUnits);
        usort(
            $indicesByDescendingFraction,
            fn(int $a, int $b): int => ($exactUnitPricesInMinorUnits[$b] - $unitPricesInMinorUnits[$b]) <=> ($exactUnitPricesInMinorUnits[$a] - $unitPricesInMinorUnits[$a]),
        );
        // A child takes another minor unit for each of its pieces, so the remainder goes to the children whose quantity
        // still fits into it, until none fits anymore.
        do {
            $hasDistributedMinorUnits = false;
            foreach ($indicesByDescendingFraction as $index) {
                $quantity = $childrenInParcel[$index]->getOrderLineItem()->getQuantity();
                if ($quantity <= $remainingMinorUnits) {
                    $unitPricesInMinorUnits[$index] += 1;
                    $remainingMinorUnits -= $quantity;
                    $hasDistributedMinorUnits = true;
                }
            }
        } while ($hasDistributedMinorUnits);

        foreach ($childrenInParcel as $index => $child) {
            $child->getParcelItem()->setUnitPrice(new MoneyValue(
                $unitPricesInMinorUnits[$index] / $minorUnitsPerMajorUnit,
                $parentPrice->getCurrency(),
            ));
        }
    }

    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return array<string, OrderLineItemParcelMapping[]>
     */
    private function groupChildrenByParentId(array $items): array
    {
        $childrenByParentId = [];

        foreach ($items as $item) {
            $parentId = $item->getOrderLineItem()->getParentId();
            if ($parentId !== null) {
                $childrenByParentId[$parentId][] = $item;
            }
        }

        return $childrenByParentId;
    }

    /**
     * @param OrderLineItemParcelMapping[] $items
     */
    private function findItemByOrderLineItemId(array $items, string $orderLineItemId): OrderLineItemParcelMapping
    {
        foreach ($items as $item) {
            if ($item->getOrderLineItem()->getId() === $orderLineItemId) {
                return $item;
            }
        }

        throw new LogicException('Missing entry which should be guaranteed.');
    }

    /**
     * @param OrderLineItemParcelMapping[] $children
     */
    private function areAllLineItemPricesNullOrZero(array $children): bool
    {
        return array_reduce(
            $children,
            fn(bool $carry, OrderLineItemParcelMapping $child) => $carry && ($child->getOrderLineItem()->getPrice()?->getTotalPrice() ?? 0.0) === 0.0,
            true,
        );
    }

    /**
     * @param OrderLineItemParcelMapping[] $children
     */
    private function isAnyLineItemQuantityZero(array $children): bool
    {
        return array_reduce(
            $children,
            fn(bool $carry, OrderLineItemParcelMapping $child) => $carry || $child->getOrderLineItem()->getQuantity() === 0,
            false,
        );
    }
}
