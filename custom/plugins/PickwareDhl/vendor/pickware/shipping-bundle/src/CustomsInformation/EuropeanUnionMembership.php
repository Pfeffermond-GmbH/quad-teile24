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

use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\Shipment\Address;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\Country\CountryDefinition;
use Symfony\Contracts\Service\ResetInterface;

class EuropeanUnionMembership implements ResetInterface
{
    // Parts of member states outside the EU customs territory that share the member state's country code
    private const ZIP_CODE_PREFIXES_OUTSIDE_CUSTOMS_TERRITORY = [
        'DK' => [
            '39',
        ],
        'ES' => [
            '35',
            '38',
            '51',
            '52',
        ],
        'FI' => [
            '22',
            'AX',
        ],
        'FR' => [
            '97',
            '984',
            '986',
            '987',
            '988',
        ],
        'GR' => [
            '63086',
            '63087',
        ],
        'IT' => [
            '22061',
            '23041',
        ],
    ];

    /**
     * @var array<string, bool>|null
     */
    private ?array $isMemberStateByCountryIso = null;

    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function isMemberState(string $countryIso, Context $context): bool
    {
        if ($this->isMemberStateByCountryIso === null) {
            /** @var CountryCollection $countries */
            $countries = $this->entityManager->findAll(CountryDefinition::class, $context);
            $this->isMemberStateByCountryIso = [];
            foreach ($countries as $country) {
                $this->isMemberStateByCountryIso[mb_strtoupper((string) $country->getIso())] = $country->getIsEu();
            }
        }

        return $this->isMemberStateByCountryIso[mb_strtoupper($countryIso)] ?? false;
    }

    public function isInCustomsTerritory(Address $address, Context $context): bool
    {
        $countryIso = mb_strtoupper($address->getCountryIso());
        if (!$this->isMemberState($countryIso, $context)) {
            return false;
        }
        $zipCode = preg_replace('/[^0-9A-Z]/', '', mb_strtoupper($address->getZipCode())) ?? '';
        foreach (self::ZIP_CODE_PREFIXES_OUTSIDE_CUSTOMS_TERRITORY[$countryIso] ?? [] as $prefix) {
            if (str_starts_with($zipCode, $prefix)) {
                return false;
            }
        }

        return true;
    }

    public function reset(): void
    {
        $this->isMemberStateByCountryIso = null;
    }
}
