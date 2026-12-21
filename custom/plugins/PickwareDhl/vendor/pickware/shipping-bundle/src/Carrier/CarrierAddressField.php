<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;

enum CarrierAddressField
{
    case Name;
    case Company;
    case Street;
    case HouseNumber;
    case AddressAddition;
    case ZipCode;
    case City;
    case State;
    case Country;
    case Phone;
    case Email;

    public function getLabel(): TranslatedText
    {
        return match ($this) {
            self::Name => new TranslatedText(german: 'Name', english: 'Name'),
            self::Company => new TranslatedText(german: 'Firma', english: 'Company'),
            self::Street => new TranslatedText(german: 'Straße', english: 'Street'),
            self::HouseNumber => new TranslatedText(german: 'Hausnummer', english: 'House number'),
            self::AddressAddition => new TranslatedText(german: 'Adresszusatz', english: 'Address addition'),
            self::ZipCode => new TranslatedText(german: 'Postleitzahl', english: 'Zip code'),
            self::City => new TranslatedText(german: 'Ort', english: 'City'),
            self::State => new TranslatedText(german: 'Bundesland', english: 'State'),
            self::Country => new TranslatedText(german: 'Land', english: 'Country'),
            self::Phone => new TranslatedText(german: 'Telefonnummer', english: 'Phone'),
            self::Email => new TranslatedText(german: 'E-Mail-Adresse', english: 'Email address'),
        };
    }

    /**
     * „Postleitzahl der Lieferadresse“ / "Zip code of the delivery address"
     */
    public function getLabelOfAddress(CarrierAddressRole $role): TranslatedText
    {
        return new TranslatedText(
            german: sprintf('%s der %s', $this->getLabel()->getGerman(), $role->getLabel()->getGerman()),
            english: sprintf('%s of the %s', $this->getLabel()->getEnglish(), $role->getLabel()->getEnglish()),
        );
    }
}
