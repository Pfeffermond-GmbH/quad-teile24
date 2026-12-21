<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\ImportExport;

use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberEntity;
use Shopware\Core\Content\ImportExport\DataAbstractionLayer\Serializer\Field\AbstractFieldSerializer;
use Shopware\Core\Content\ImportExport\ImportExportException;
use Shopware\Core\Content\ImportExport\Struct\Config;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Maps all tariff numbers of a product to a single import/export column. Entries are separated by "|", each entry is
 * either the default tariff number or a country-specific one prefixed with its country ISO code, e.g.
 * "12345678|US:87654321".
 */
#[AutoconfigureTag('shopware.import_export.field_serializer')]
class CountrySpecificTariffNumberSerializer extends AbstractFieldSerializer
{
    private const ENTRY_DELIMITER = '|';
    private const COUNTRY_ISO_CODE_DELIMITER = ':';

    public function serialize(Config $config, Field $field, $value): iterable
    {
        $tariffNumbersByCountryIsoCode = [];
        foreach (is_iterable($value) ? $value : [] as $tariffNumber) {
            if ($tariffNumber instanceof CountrySpecificTariffNumberEntity) {
                $tariffNumbersByCountryIsoCode[$tariffNumber->getCountryIsoCode()] = $tariffNumber->getTariffNumber();
            } elseif (is_array($tariffNumber) && isset($tariffNumber['tariffNumber'])) {
                $tariffNumbersByCountryIsoCode[(string) ($tariffNumber['countryIsoCode'] ?? '')] = (string) $tariffNumber['tariffNumber'];
            }
        }

        yield $field->getPropertyName() => $this->formatEntries($tariffNumbersByCountryIsoCode);
    }

    public function deserialize(Config $config, Field $field, $value): mixed
    {
        if (!is_string($value)) {
            return null;
        }

        $payload = [];
        foreach ($this->parseEntries($field->getPropertyName(), $value) as $countryIsoCode => $tariffNumber) {
            $payload[] = [
                'countryIsoCode' => (string) $countryIsoCode,
                'tariffNumber' => $tariffNumber,
            ];
        }

        return $payload === [] ? null : $payload;
    }

    public function supports(Field $field): bool
    {
        return $field instanceof OneToManyAssociationField
            && $field->getReferenceClass() === CountrySpecificTariffNumberDefinition::class;
    }

    public function getDecorated(): AbstractFieldSerializer
    {
        throw new DecorationPatternException(self::class);
    }

    /**
     * @param array<string, string> $tariffNumbersByCountryIsoCode
     */
    private function formatEntries(array $tariffNumbersByCountryIsoCode): string
    {
        $defaultTariffNumber = $tariffNumbersByCountryIsoCode[''] ?? null;
        unset($tariffNumbersByCountryIsoCode['']);
        ksort($tariffNumbersByCountryIsoCode);

        $entries = $defaultTariffNumber === null ? [] : [$defaultTariffNumber];
        foreach ($tariffNumbersByCountryIsoCode as $countryIsoCode => $tariffNumber) {
            $entries[] = $countryIsoCode . self::COUNTRY_ISO_CODE_DELIMITER . $tariffNumber;
        }

        return implode(self::ENTRY_DELIMITER, $entries);
    }

    /**
     * @return array<string, string>
     */
    private function parseEntries(string $fieldName, string $value): array
    {
        $tariffNumbersByCountryIsoCode = [];
        foreach (explode(self::ENTRY_DELIMITER, $value) as $entry) {
            $parts = explode(self::COUNTRY_ISO_CODE_DELIMITER, $entry, 2);
            $isCountrySpecific = count($parts) === 2;
            $tariffNumber = trim($isCountrySpecific ? $parts[1] : $parts[0]);
            if ($tariffNumber === '') {
                continue;
            }
            $countryIsoCode = $isCountrySpecific ? mb_strtoupper(trim($parts[0])) : '';
            // Without this a "':1234'" entry would silently overwrite the default tariff number instead.
            if ($isCountrySpecific && $countryIsoCode === '') {
                throw ImportExportException::deserializationFailed($fieldName, $value, 'country-specific tariff numbers');
            }
            $tariffNumbersByCountryIsoCode[$countryIsoCode] = $tariffNumber;
        }

        return $tariffNumbersByCountryIsoCode;
    }
}
