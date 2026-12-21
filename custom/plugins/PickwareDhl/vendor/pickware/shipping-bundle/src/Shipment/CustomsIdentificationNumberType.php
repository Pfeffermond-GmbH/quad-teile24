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

enum CustomsIdentificationNumberType: string
{
    /** Economic Operators Registration and Identification number (EU) */
    case Eori = 'eori';
    /** Value Added Tax identification number */
    case Vat = 'vat';
    /** Import One-Stop Shop number (EU) */
    case Ioss = 'ioss';
    /** UK Internal Market Scheme number */
    case Ukims = 'ukims';
    /** VAT On E-Commerce number (Norway) */
    case Voec = 'voec';
    /** Registro Federal de Contribuyentes (Mexican tax ID) */
    case Rfc = 'rfc';
    /** Employer Identification Number (US) */
    case Ein = 'ein';
    /** Social Security Number (US) */
    case Ssn = 'ssn';
    /** Goods and Services Tax number */
    case Gst = 'gst';
    /** Any number that does not fit another type */
    case Other = 'other';

    /**
     * The type a tax registration number issued by the given country most likely has. Mirrors
     * suggestedTypesByIssuerCountry in Administration/address/customs-identification-number-types.js.
     */
    public static function forIssuerCountry(string $issuerCountryIsoCode, self $default): self
    {
        return match ($issuerCountryIsoCode) {
            'MX' => self::Rfc,
            'US' => self::Ein,
            'CA', 'AU', 'IN', 'NZ' => self::Gst,
            default => $default,
        };
    }
}
