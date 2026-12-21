<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation;

use Pickware\MoneyBundle\Currency;
use Pickware\MoneyBundle\CurrencyConverter;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\MoneyBundle\ShopwareCurrencyConverter;
use Pickware\MoneyBundle\ShopwareCurrencyConverterException;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Converts customs and insurance values with the currencies configured in Shopware and reports a currency with the
 * conversion factor 0 as a shipment error that links the currency in the Administration.
 */
class CustomsCurrencyConverter implements CurrencyConverter
{
    public function __construct(
        #[Autowire(service: ShopwareCurrencyConverter::class)]
        private readonly CurrencyConverter $shopwareCurrencyConverter,
    ) {}

    public function convertMoneyValueToCurrency(MoneyValue $moneyValue, Currency $currency, Context $context): MoneyValue
    {
        try {
            return $this->shopwareCurrencyConverter->convertMoneyValueToCurrency($moneyValue, $currency, $context);
        } catch (ShopwareCurrencyConverterException $exception) {
            if ($exception->getCurrencyId() === null || $exception->getCurrency() === null) {
                throw $exception;
            }

            throw ShipmentException::currencyConversionFactorIsZero(
                $exception->getCurrencyId(),
                $exception->getCurrency()->getIsoCode(),
                $exception,
            );
        }
    }
}
