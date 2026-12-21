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

use Pickware\MoneyBundle\Currency;
use Pickware\MoneyBundle\CurrencyConverter;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\ShippingBundle\CustomsInformation\CustomsCurrencyConverter;
use Pickware\ShippingBundle\ParcelHydration\OrderLineItemParcelMapping;
use Shopware\Core\Content\Product\ProductEntity;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * This processor sets a fallback unit price for parcel items used as the customs value,
 * for line items whose unit price is effectively zero. We treat any price below 0.001 as zero
 * (since the smallest currency precision is three decimal places) to avoid floating point inaccuracies.
 *
 * Fallback logic:
 * 1. Use the fallback customs value from the product custom field, if available and > 0.
 * 2. If not available, use the product's net price (if the order is tax-free), otherwise its gross price.
 *    When the product has no decoupled price for the order currency, the default currency price is converted
 *    via the exchange rate instead of falling back to zero.
 */
class SetCustomsValueFallbackProcessor implements ParcelItemsProcessor
{
    public function __construct(
        #[Autowire(service: CustomsCurrencyConverter::class)]
        private readonly CurrencyConverter $currencyConverter,
        private readonly ProductCustomsValueResolver $productCustomsValueResolver,
    ) {}

    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return OrderLineItemParcelMapping[]
     */
    public function process(array $items, ProcessorContext $processorContext): array
    {
        $commonShippingConfig = $processorContext->getCommonShippingConfig();
        $useCustomsValuePriority = $commonShippingConfig->prioritizeProductCustomsValueForParcelItemCustomsValue();

        foreach ($items as $item) {
            $orderLineItem = $item->getOrderLineItem();
            $parcelItem = $item->getParcelItem();

            if (!$parcelItem) {
                continue;
            }

            $product = $orderLineItem->getProduct();
            if (!$product) {
                continue;
            }

            $customsValueFallback = $this->productCustomsValueResolver->getConfiguredCustomsValueInOrderCurrency(
                $product,
                $processorContext,
            );

            $unitPriceIsZero = ($parcelItem->getUnitPrice()?->getValue() ?? 0.0) < 0.001;
            // A component gets its prioritized customs value only after the parent price is distributed by the item prices.
            $isCustomsValuePrioritized = $useCustomsValuePriority && $orderLineItem->getParentId() === null;

            if ($customsValueFallback && ($isCustomsValuePrioritized || $unitPriceIsZero)) {
                $parcelItem->setUnitPrice($customsValueFallback);

                continue;
            }

            if (!$unitPriceIsZero) {
                continue;
            }

            $parcelItem->setUnitPrice(
                $this->getProductPriceInOrderCurrency($product, $processorContext),
            );
        }

        return $items;
    }

    /**
     * Resolves the product price in the order currency. If the product has a decoupled price for the order currency,
     * that price is used directly. Otherwise (e.g. when the foreign currency price is coupled to the default currency
     * and therefore not stored independently), the default currency price is converted via the exchange rate. Without
     * this conversion the fallback would be zero, which nulls the whole parcel value and breaks customs documents.
     */
    private function getProductPriceInOrderCurrency(
        ProductEntity $product,
        ProcessorContext $processorContext,
    ): MoneyValue {
        $useNetPrice = $processorContext->isOrderTaxFree();
        $orderCurrency = new Currency($processorContext->getOrderCurrency()->getIsoCode());

        $orderCurrencyPrice = $product->getPrice()?->getCurrencyPrice($processorContext->getOrderCurrency()->getId(), false);
        if ($orderCurrencyPrice !== null) {
            $priceValue = $useNetPrice ? $orderCurrencyPrice->getNet() : $orderCurrencyPrice->getGross();

            return new MoneyValue($priceValue, $orderCurrency);
        }

        $defaultCurrencyPrice = $product->getPrice()?->getCurrencyPrice($processorContext->getDefaultCurrency()->getId(), false);
        if ($defaultCurrencyPrice === null) {
            return new MoneyValue(0.0, $orderCurrency);
        }

        $priceValue = $useNetPrice ? $defaultCurrencyPrice->getNet() : $defaultCurrencyPrice->getGross();
        $priceInDefaultCurrency = new MoneyValue(
            $priceValue,
            new Currency($processorContext->getDefaultCurrency()->getIsoCode()),
        );

        if ($processorContext->getDefaultCurrency()->getIsoCode() === $processorContext->getOrderCurrency()->getIsoCode()) {
            return $priceInDefaultCurrency;
        }

        return $this->currencyConverter->convertMoneyValueToCurrency(
            $priceInDefaultCurrency,
            $orderCurrency,
            $processorContext->getShopwareContext(),
        );
    }
}
