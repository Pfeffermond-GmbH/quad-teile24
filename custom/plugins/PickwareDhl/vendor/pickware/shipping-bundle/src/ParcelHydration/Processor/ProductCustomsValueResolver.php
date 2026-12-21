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
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Shopware\Core\Content\Product\ProductEntity;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ProductCustomsValueResolver
{
    public function __construct(
        #[Autowire(service: CustomsCurrencyConverter::class)]
        private readonly CurrencyConverter $currencyConverter,
    ) {}

    /**
     * Returns the customs value configured at the product, converted into the order currency, or null if none is configured.
     */
    public function getConfiguredCustomsValueInOrderCurrency(
        ProductEntity $product,
        ProcessorContext $processorContext,
    ): ?MoneyValue {
        $customFields = $product->getTranslation('customFields');
        $customsValueFieldName = CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_CUSTOMS_VALUE;
        $configuredCustomsValue = $customFields[$customsValueFieldName] ?? null;

        if ($configuredCustomsValue === null) {
            return null;
        }

        if ($configuredCustomsValue < 0.001) {
            return null;
        }

        $customsValue = new MoneyValue(
            $configuredCustomsValue,
            new Currency($processorContext->getDefaultCurrency()->getIsoCode()),
        );

        if ($processorContext->getDefaultCurrency()->getIsoCode() !== $processorContext->getOrderCurrency()->getIsoCode()) {
            $customsValue = $this->currencyConverter->convertMoneyValueToCurrency(
                $customsValue,
                new Currency($processorContext->getOrderCurrency()->getIsoCode()),
                $processorContext->getShopwareContext(),
            );
        }

        return $customsValue;
    }
}
