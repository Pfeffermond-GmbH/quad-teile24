<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Model;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<CountrySpecificTariffNumberEntity>
 */
class CountrySpecificTariffNumberCollection extends EntityCollection
{
    public function getTariffNumberForDestinationCountry(?string $destinationCountryIsoCode): ?string
    {
        if ($destinationCountryIsoCode !== null) {
            foreach ($this->getIterator() as $tariffNumber) {
                // Case-insensitive to match the utf8mb4_unicode_ci collation of the persisted country ISO codes
                $countryIsoCode = $tariffNumber->getCountryIsoCode();
                if ($countryIsoCode !== '' && strcasecmp($countryIsoCode, $destinationCountryIsoCode) === 0) {
                    return $tariffNumber->getTariffNumber();
                }
            }
        }

        return $this->getDefaultTariffNumber();
    }

    public function getDefaultTariffNumber(): ?string
    {
        foreach ($this->getIterator() as $tariffNumber) {
            if ($tariffNumber->getCountryIsoCode() === '') {
                return $tariffNumber->getTariffNumber();
            }
        }

        return null;
    }

    protected function getExpectedClass(): string
    {
        return CountrySpecificTariffNumberEntity::class;
    }
}
