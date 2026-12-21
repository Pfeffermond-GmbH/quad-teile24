<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use InvalidArgumentException;
use JsonSerializable;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use VIISON\AddressSplitter\AddressSplitter;
use VIISON\AddressSplitter\Exceptions\SplittingException;

#[Exclude]
class Address implements JsonSerializable
{
    /**
     * @param string $customsReference @deprecated Kept in its released position so callers released before typed customs numbers keep constructing; use $customsIdentificationNumbers instead.
     * @param list<CustomsIdentificationNumber> $customsIdentificationNumbers Numbers identifying this person/company at the customs, e.g. an EORI number or a VAT ID. Usually not mandatory.
     */
    public function __construct(
        private string $firstName = '',
        private string $lastName = '',
        private string $company = '',
        private string $department = '',
        private string $addressAddition = '',
        private string $street = '',
        private string $houseNumber = '',
        private string $city = '',
        private string $zipCode = '',
        /* @var string $countryIso ISO 3166-1 alpha-2 (2 character) code (e.g. DE for Germany) */
        private string $countryIso = '',
        /* @var string $stateIso ISO 3166-2 code (e.g. DE-HE for Hesse) */
        private string $stateIso = '',
        private string $phone = '',
        private string $email = '',
        string $customsReference = '',
        private array $customsIdentificationNumbers = [],
    ) {
        $this->customsIdentificationNumbers = self::withoutBlankNumbers($this->customsIdentificationNumbers);
        if ($this->customsIdentificationNumbers === []) {
            $this->customsIdentificationNumbers = self::convertLegacyCustomsReference($customsReference, $this->countryIso);
        }
    }

    public static function fromShopwareOrderAddress(OrderAddressEntity $orderAddress): Address
    {
        return self::fromShopwareAddress($orderAddress);
    }

    public static function fromShopwareCustomerAddress(CustomerAddressEntity $customerAddress): Address
    {
        return self::fromShopwareAddress($customerAddress);
    }

    private static function fromShopwareAddress(OrderAddressEntity|CustomerAddressEntity $shopwareAddress): Address
    {
        $self = new self();

        $addressAdditions = [];

        $self->firstName = $shopwareAddress->getFirstName();
        $self->lastName = $shopwareAddress->getLastName();
        $self->company = $shopwareAddress->getCompany() ?: '';
        $self->department = $shopwareAddress->getDepartment() ?: '';

        $self->city = $shopwareAddress->getCity();
        $self->zipCode = $shopwareAddress->getZipcode() ?? '';
        $self->countryIso = $shopwareAddress->getCountry()?->getIso() ?? '';
        $self->stateIso = $shopwareAddress->getCountryState() ? $shopwareAddress->getCountryState()->getShortCode() : '';
        $self->phone = $shopwareAddress->getPhoneNumber() ?: '';

        $addressAdditions[] = $shopwareAddress->getAdditionalAddressLine1();
        $addressAdditions[] = $shopwareAddress->getAdditionalAddressLine2();

        try {
            $splitAddress = AddressSplitter::splitAddress($shopwareAddress->getStreet());
            $self->street = $splitAddress['streetName'];
            $self->houseNumber = $splitAddress['houseNumber'];
            $addressAdditions[] = $splitAddress['additionToAddress1'];
            $addressAdditions[] = $splitAddress['additionToAddress2'];
        } catch (SplittingException $e) {
            $self->street = $shopwareAddress->getStreet();
        }

        $self->addressAddition = implode('; ', array_filter($addressAdditions));

        return $self;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $array = get_object_vars($this);
        $array['customsIdentificationNumbers'] = array_map(
            fn(CustomsIdentificationNumber $customsIdentificationNumber) => $customsIdentificationNumber->jsonSerialize(),
            $this->customsIdentificationNumbers,
        );

        return $array;
    }

    /**
     * @param array<string, mixed> $array
     */
    public static function fromArray(array $array): self
    {
        $self = new self();

        foreach ($array as $key => $value) {
            if ($key !== 'customsIdentificationNumbers' && property_exists(self::class, $key)) {
                $self->$key = (string) $value;
            }
        }

        if (isset($array['customsIdentificationNumbers'])) {
            $self->customsIdentificationNumbers = self::withoutBlankNumbers(array_map(
                CustomsIdentificationNumber::fromArray(...),
                $array['customsIdentificationNumbers'],
            ));
        } else {
            $self->customsIdentificationNumbers = self::convertLegacyCustomsReference(
                (string) ($array['customsReference'] ?? ''),
                $self->countryIso,
            );
        }

        return $self;
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    private static function convertLegacyCustomsReference(string $customsReference, string $countryIso): array
    {
        if (trim($customsReference) === '') {
            return [];
        }

        return [CustomsIdentificationNumber::fromLegacyCustomsReference($customsReference, trim($countryIso))];
    }

    /**
     * @param array<CustomsIdentificationNumber> $customsIdentificationNumbers
     * @return list<CustomsIdentificationNumber>
     */
    private static function withoutBlankNumbers(array $customsIdentificationNumbers): array
    {
        return array_values(array_filter(
            $customsIdentificationNumbers,
            fn(CustomsIdentificationNumber $customsIdentificationNumber) => $customsIdentificationNumber->getTrimmedNumber() !== '',
        ));
    }

    public function getFirstName(): string
    {
        return trim($this->firstName);
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getAddressAddition(): string
    {
        return trim($this->addressAddition);
    }

    public function setAddressAddition(string $addressAddition): void
    {
        $this->addressAddition = $addressAddition;
    }

    public function getStreet(): string
    {
        return trim($this->street);
    }

    public function setStreet(string $street): void
    {
        $this->street = $street;
    }

    public function getHouseNumber(): string
    {
        return trim($this->houseNumber);
    }

    public function setHouseNumber(string $houseNumber): void
    {
        $this->houseNumber = $houseNumber;
    }

    public function getZipCode(): string
    {
        return trim($this->zipCode);
    }

    public function setZipCode(string $zipCode): void
    {
        $this->zipCode = $zipCode;
    }

    public function getCountry(): ?Country
    {
        if (!$this->countryIso) {
            return null;
        }

        return new Country($this->countryIso);
    }

    /**
     * @return string ISO 3166-1 alpha-2 (2 character) code (e.g. DE for Germany)
     */
    public function getCountryIso(): string
    {
        return trim($this->countryIso);
    }

    /**
     * @param string $countryIso ISO 3166-1 alpha-2 (2 character) code (e.g. DE for Germany)
     */
    public function setCountryIso(string $countryIso): void
    {
        $this->countryIso = $countryIso;
    }

    public function getPhone(): string
    {
        return trim($this->phone);
    }

    public function setPhone(string $phone): void
    {
        $this->phone = $phone;
    }

    public function getEmail(): string
    {
        return trim($this->email);
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getLastName(): string
    {
        return trim($this->lastName);
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getCompany(): string
    {
        return trim($this->company);
    }

    public function setCompany(string $company): void
    {
        $this->company = $company;
    }

    public function getCity(): string
    {
        return trim($this->city);
    }

    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    public function getDepartment(): string
    {
        return trim($this->department);
    }

    public function setDepartment(string $department): void
    {
        $this->department = $department;
    }

    public function getHouseNumberBase(): string
    {
        try {
            $splitHouseNumber = AddressSplitter::splitHouseNumber($this->houseNumber);

            return trim($splitHouseNumber['base']);
        } catch (SplittingException $e) {
            return trim($this->houseNumber);
        }
    }

    public function getHouseNumberExtension(): string
    {
        try {
            $splitHouseNumber = AddressSplitter::splitHouseNumber($this->houseNumber);

            return trim($splitHouseNumber['extension']);
        } catch (SplittingException $e) {
            return '';
        }
    }

    /**
     * @return string ISO 3166-2 code (e.g. DE-HE for Hesse)
     */
    public function getStateIso(): string
    {
        return trim($this->stateIso);
    }

    /**
     * @param string $stateIso ISO 3166-2 code (e.g. DE-HE for Hesse)
     */
    public function setStateIso(string $stateIso): void
    {
        $this->stateIso = $stateIso;
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    public function getCustomsIdentificationNumbers(): array
    {
        return $this->customsIdentificationNumbers;
    }

    /**
     * @param list<CustomsIdentificationNumber> $customsIdentificationNumbers
     */
    public function setCustomsIdentificationNumbers(array $customsIdentificationNumbers): void
    {
        $this->customsIdentificationNumbers = self::withoutBlankNumbers($customsIdentificationNumbers);
    }

    public function hasCustomsIdentificationNumbers(): bool
    {
        return $this->customsIdentificationNumbers !== [];
    }

    public function getFirstCustomsIdentificationNumber(): ?CustomsIdentificationNumber
    {
        return $this->customsIdentificationNumbers[0] ?? null;
    }

    public function getCustomsIdentificationNumberOfType(CustomsIdentificationNumberType $type): ?CustomsIdentificationNumber
    {
        foreach ($this->customsIdentificationNumbers as $customsIdentificationNumber) {
            if ($customsIdentificationNumber->type === $type) {
                return $customsIdentificationNumber;
            }
        }

        return null;
    }

    // For carriers with a single customs reference field: the number the destination's customs most likely knows this party by.
    public function getCustomsIdentificationNumberForReceiver(self $receiverAddress): ?CustomsIdentificationNumber
    {
        $destinationCountryIsoCode = mb_strtoupper($receiverAddress->getCountryIso());
        // Norway's VOEC scheme covers deliveries to private customers only.
        if ($destinationCountryIsoCode === 'NO' && $receiverAddress->getCompany() === '') {
            $voecNumber = $this->findCustomsIdentificationNumberIssuedBy(CustomsIdentificationNumberType::Voec, 'NO');
            if ($voecNumber !== null) {
                return $voecNumber;
            }
        }

        $typesByPreference = [
            CustomsIdentificationNumberType::Eori,
            CustomsIdentificationNumberType::Vat,
        ];
        foreach ($typesByPreference as $type) {
            $numberIssuedByDestination = $this->findCustomsIdentificationNumberIssuedBy($type, $destinationCountryIsoCode);
            if ($numberIssuedByDestination !== null) {
                return $numberIssuedByDestination;
            }
        }
        foreach ($typesByPreference as $type) {
            $number = $this->getCustomsIdentificationNumberOfType($type);
            if ($number !== null) {
                return $number;
            }
        }

        return $this->getFirstCustomsIdentificationNumber();
    }

    private function findCustomsIdentificationNumberIssuedBy(
        CustomsIdentificationNumberType $type,
        string $issuerCountryIsoCode,
    ): ?CustomsIdentificationNumber {
        foreach ($this->customsIdentificationNumbers as $customsIdentificationNumber) {
            if (
                $customsIdentificationNumber->type === $type
                && mb_strtoupper($customsIdentificationNumber->issuerCountryIsoCode) === $issuerCountryIsoCode
            ) {
                return $customsIdentificationNumber;
            }
        }

        return null;
    }

    /**
     * @deprecated Use getFirstCustomsIdentificationNumber() or getCustomsIdentificationNumberOfType() instead.
     */
    public function getCustomsReference(): string
    {
        return $this->getFirstCustomsIdentificationNumber()?->getTrimmedNumber() ?? '';
    }

    /**
     * @deprecated Use setCustomsIdentificationNumbers() instead.
     */
    public function setCustomsReference(string $customsReference): void
    {
        $this->customsIdentificationNumbers = self::convertLegacyCustomsReference($customsReference, $this->countryIso);
    }

    public function copy(): self
    {
        return clone $this;
    }

    public function copyWithoutEmail(): self
    {
        $copy = clone $this;
        $copy->email = '';

        return $copy;
    }

    public function copyWithoutPhone(): self
    {
        $copy = clone $this;
        $copy->phone = '';

        return $copy;
    }

    public function getFullName(): string
    {
        return trim(sprintf('%s %s', $this->getFirstName(), $this->getLastName()));
    }

    public function getCompanyWithDepartment(): string
    {
        return trim(
            sprintf('%s, %s', $this->getCompany(), $this->getDepartment()),
            " \t\n\r\0\x0B,",
        );
    }

    /**
     * Returns an array containing all name information from the address but with as few entries as possible.
     *
     * See unit tests for examples.
     *
     * @param string[]|null $keys Use these strings as keys instead of numeric keys
     * @param bool|null $prioritizeCompanyIfSet Whether the company should be the first entry in the array if set
     * @return string[]
     */
    public function getOptimizedNameArray(?array $keys = null, ?bool $prioritizeCompanyIfSet = false): array
    {
        $names = [
            sprintf('%s %s', $this->getFirstName(), $this->getLastName()),
            sprintf('%s, %s', $this->getCompany(), $this->getDepartment()),
            $this->getAddressAddition(),
        ];

        if ($prioritizeCompanyIfSet === true) {
            $company = array_splice($names, 1, 1);
            $names = array_merge($company, $names);
        }

        $names = array_values(array_filter(array_map(fn($name) => trim($name, " \t\n\r\0\x0B,"), $names)));

        if ($keys === null) {
            return $names;
        }

        if (count($keys) !== 3) {
            throw new InvalidArgumentException(
                sprintf('Method %s currently only works with exactly 3 keys.', __METHOD__),
            );
        }

        $keys = array_slice($keys, 0, count($names));

        return array_combine($keys, $names);
    }
}
