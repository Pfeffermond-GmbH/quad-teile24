<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\AddressCheck;

use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFinding;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFindingField;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFindingSeverity;
use Pickware\ShippingBundle\AddressCorrecting\AddressCorrectingService;
use Pickware\ShippingBundle\Shipment\Address;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Country\CountryDefinition;
use Shopware\Core\System\Country\CountryEntity;

class AddressCheckRuleService
{
    // A pickup location has no house number, so the house number rule skips it
    private const PICKUP_LOCATION_PATTERN = '/\\b(packstation|post ?filiale|paketshop)\\b/iu';

    /**
     * Addresses in other countries, e.g. Ireland and Great Britain, often have no house number
     */
    private const HOUSE_NUMBER_REQUIRED_COUNTRY_ISOS = [
        'DE',
        'AT',
        'CH',
        'NL',
        'BE',
        'LU',
    ];

    // The fallback values of the Shopify order import (ShopifyFallbackValues), which this bundle must not import
    private const PLACEHOLDER_STREET = 'Unbekannte Straße';
    private const PLACEHOLDER_CITY = 'Unbekannte Stadt';
    private const PLACEHOLDER_ZIP_CODE = '00000';
    private const PLACEHOLDER_COUNTRY_ISO = 'ZZ';

    public function __construct(
        private readonly AddressCorrectingService $addressCorrectingService,
        private readonly EntityManager $entityManager,
    ) {}

    /**
     * Checks the address the way a shipping label sends it: split into street and house number and corrected by the
     * address corrections of the installed carriers.
     *
     * @return ImmutableCollection<AddressCheckFinding>
     */
    public function checkAddress(Address $address, Context $context): ImmutableCollection
    {
        $correctedAddress = $this->addressCorrectingService->correctAddress($address);
        $street = trim(sprintf('%s %s', $address->getStreet(), $address->getHouseNumber()));
        $isPickupLocation = preg_match(self::PICKUP_LOCATION_PATTERN, implode(' ', [
            $correctedAddress->getStreet(),
            $street,
            $address->getAddressAddition(),
        ])) === 1;
        $isPlaceholderStreet = $street === self::PLACEHOLDER_STREET;
        $isPlaceholderZipCode = $address->getZipCode() === self::PLACEHOLDER_ZIP_CODE;

        $findings = [];
        if (
            $correctedAddress->getHouseNumber() === ''
            && in_array($address->getCountryIso(), self::HOUSE_NUMBER_REQUIRED_COUNTRY_ISOS, true)
            && !$isPickupLocation
            && !$isPlaceholderStreet
        ) {
            $findings[] = self::createError(
                AddressCheckFindingField::HouseNumber,
                'house_number_missing',
                'The street contains no house number.',
            );
        }
        if ($isPlaceholderStreet) {
            $findings[] = self::createError(
                AddressCheckFindingField::Street,
                'placeholder_street',
                'The street is a placeholder from the Shopify order import.',
            );
        }
        if ($address->getCity() === self::PLACEHOLDER_CITY) {
            $findings[] = self::createError(
                AddressCheckFindingField::City,
                'placeholder_city',
                'The city is a placeholder from the Shopify order import.',
            );
        }
        if ($isPlaceholderZipCode) {
            $findings[] = self::createError(
                AddressCheckFindingField::ZipCode,
                'placeholder_zip_code',
                'The zip code is a placeholder from the Shopify order import.',
            );
        }
        if ($address->getCountryIso() === self::PLACEHOLDER_COUNTRY_ISO) {
            $findings[] = self::createError(
                AddressCheckFindingField::Country,
                'placeholder_country',
                'The country is a placeholder from the Shopify order import.',
            );
        }
        if (!$isPlaceholderZipCode && !$this->matchesPostalCodePatternOfCountry($address, $context)) {
            $findings[] = new AddressCheckFinding(
                field: AddressCheckFindingField::ZipCode,
                code: 'zip_code_invalid_for_country',
                message: 'The zip code does not match the format of the country.',
                severity: AddressCheckFindingSeverity::Warning,
                source: AddressCheckFinding::SOURCE_RULES,
                suggestion: null,
            );
        }

        return ImmutableCollection::create($findings);
    }

    private static function createError(AddressCheckFindingField $field, string $code, string $message): AddressCheckFinding
    {
        return new AddressCheckFinding(
            field: $field,
            code: $code,
            message: $message,
            severity: AddressCheckFindingSeverity::Error,
            source: AddressCheckFinding::SOURCE_RULES,
            suggestion: null,
        );
    }

    private function matchesPostalCodePatternOfCountry(Address $address, Context $context): bool
    {
        /** @var ?CountryEntity $country */
        $country = $address->getCountryIso() === '' ? null : $this->entityManager->findBy(
            CountryDefinition::class,
            ['iso' => $address->getCountryIso()],
            $context,
        )->first();
        $pattern = $country?->getCheckAdvancedPostalCodePattern() ? $country->getAdvancedPostalCodePattern() : $country?->getDefaultPostalCodePattern();
        if ($pattern === null || $pattern === '') {
            return true;
        }

        return preg_match(sprintf('/\\A(?:%s)\\z/i', $pattern), $address->getZipCode()) === 1;
    }
}
