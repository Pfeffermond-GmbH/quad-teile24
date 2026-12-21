<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\MoneyBundle;

class ShopwareCurrencyConverterException extends CurrencyConverterException
{
    private ?Currency $currency = null;
    private ?string $currencyId = null;

    public static function currencyNotConfigured(Currency $currency): self
    {
        $exception = new self(sprintf(
            'Currency "%s" is not configured in your Shopware installation or its conversion factor is 0.',
            $currency->getIsoCode(),
        ));
        $exception->currency = $currency;

        return $exception;
    }

    public static function conversionFactorIsZero(string $currencyId, Currency $currency): self
    {
        $exception = new self(sprintf(
            'Currency "%s" has the conversion factor 0 and cannot be converted.',
            $currency->getIsoCode(),
        ));
        $exception->currency = $currency;
        $exception->currencyId = $currencyId;

        return $exception;
    }

    public function getCurrency(): ?Currency
    {
        return $this->currency;
    }

    /**
     * Only set when the currency is configured in Shopware but has the conversion factor 0.
     */
    public function getCurrencyId(): ?string
    {
        return $this->currencyId;
    }
}
