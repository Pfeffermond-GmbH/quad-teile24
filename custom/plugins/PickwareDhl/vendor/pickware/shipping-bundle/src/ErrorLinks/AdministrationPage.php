<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ErrorLinks;

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class AdministrationPage
{
    public function __construct(
        private readonly string $path,
        private readonly TranslatedText $location,
        private readonly TranslatedText $linkTitle,
    ) {}

    public static function carrierConfiguration(string $carrierTechnicalName, string $carrierName): self
    {
        return new self(
            path: '#/pw/shipping/carrier/configuration/detail/' . $carrierTechnicalName,
            location: new TranslatedText(
                german: sprintf('Einstellungen > Erweiterungen > Versanddienstleister > %s', $carrierName),
                english: sprintf('Settings > Extensions > Carriers > %s', $carrierName),
            ),
            linkTitle: new TranslatedText(
                german: sprintf('Konfiguration von %s öffnen', $carrierName),
                english: sprintf('Open the %s configuration', $carrierName),
            ),
        );
    }

    public static function shippingMethods(): self
    {
        return new self(
            path: '#/sw/settings/shipping/index',
            location: new TranslatedText(
                german: 'Einstellungen > Versand',
                english: 'Settings > Shipping',
            ),
            linkTitle: new TranslatedText(
                german: 'Versandarten öffnen',
                english: 'Open the shipping methods',
            ),
        );
    }

    public static function commonShippingLabelSettings(): self
    {
        return new self(
            path: '#/pw/shipping/config/common',
            location: new TranslatedText(
                german: 'Einstellungen > Erweiterungen > Versandetiketten allgemein',
                english: 'Settings > Extensions > Shipping labels common',
            ),
            linkTitle: new TranslatedText(
                german: 'Allgemeine Versandetiketten-Einstellungen öffnen',
                english: 'Open the common shipping label settings',
            ),
        );
    }

    public static function mailTemplates(): self
    {
        return new self(
            path: '#/sw/mail/template/index',
            location: new TranslatedText(
                german: 'Einstellungen > E-Mail-Templates',
                english: 'Settings > Email templates',
            ),
            linkTitle: new TranslatedText(
                german: 'E-Mail-Templates öffnen',
                english: 'Open the email templates',
            ),
        );
    }

    public static function currency(string $currencyId, string $currencyIsoCode): self
    {
        return new self(
            path: '#/sw/settings/currency/detail/' . $currencyId,
            location: new TranslatedText(
                german: sprintf('Einstellungen > Währungen > %s', $currencyIsoCode),
                english: sprintf('Settings > Currencies > %s', $currencyIsoCode),
            ),
            linkTitle: new TranslatedText(
                german: sprintf('Währung %s öffnen', $currencyIsoCode),
                english: sprintf('Open the currency %s', $currencyIsoCode),
            ),
        );
    }

    /**
     * Only the carrier configuration page opens at a field, every other page ignores it.
     */
    public function showingField(string $fieldName): self
    {
        return new self(
            path: sprintf('%s?field=%s', $this->path, rawurlencode($fieldName)),
            location: $this->location,
            linkTitle: $this->linkTitle,
        );
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getLocation(): TranslatedText
    {
        return $this->location;
    }

    public function getLinkTitle(): TranslatedText
    {
        return $this->linkTitle;
    }
}
