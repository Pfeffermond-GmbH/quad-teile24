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

use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationField;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldType;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationGroup;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationGroupCollapsing;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\Config\CommonShippingConfig;
use Pickware\ShippingBundle\Config\Config;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;

// Named like the common shipping config value it replaces, which carriers of an older release still receive.
enum CarrierCustomsInformationField: string
{
    case Comment = 'customsInformationComment';
    case PermitNumbers = 'customsInformationPermitNumbers';
    case CertificateNumbers = 'customsInformationCertificateNumbers';

    public static function createConfigurationGroup(self ...$fields): ConfigurationGroup
    {
        return new ConfigurationGroup(
            name: 'customsInformation',
            label: new TranslatedText(german: 'Zoll', english: 'Customs'),
            fields: array_values(array_map(fn(self $field) => $field->createConfigurationField(), $fields)),
            collapsing: ConfigurationGroupCollapsing::Collapsed,
        );
    }

    public function getCommonShippingConfigKey(): string
    {
        return CommonShippingConfig::CONFIG_DOMAIN . '.' . $this->value;
    }

    /**
     * @return string|string[]|null
     */
    public function getValueOfShipmentBlueprint(ShipmentBlueprint $shipmentBlueprint): string|array|null
    {
        return match ($this) {
            self::Comment => $shipmentBlueprint->getComment() ?: null,
            self::PermitNumbers => $shipmentBlueprint->getPermitNumbers(),
            self::CertificateNumbers => $shipmentBlueprint->getCertificateNumbers(),
        };
    }

    public function assignToShipmentBlueprint(Config $carrierConfig, ShipmentBlueprint $shipmentBlueprint): void
    {
        match ($this) {
            self::Comment => $shipmentBlueprint->setComment($carrierConfig[$this->value] ?? null),
            self::PermitNumbers => $shipmentBlueprint->setPermitNumbers($carrierConfig->getMultilineConfigValueAsArray($this->value)),
            self::CertificateNumbers => $shipmentBlueprint->setCertificateNumbers($carrierConfig->getMultilineConfigValueAsArray($this->value)),
        };
    }

    private function createConfigurationField(): ConfigurationField
    {
        return match ($this) {
            self::Comment => new ConfigurationField(
                name: $this->value,
                type: ConfigurationFieldType::Text,
                label: new TranslatedText(german: 'Bemerkung', english: 'Comment'),
                helpText: new TranslatedText(
                    german: 'Gib hier an, wenn deine Waren bestimmten Bedingungen unterliegen, z.B. Quarantänebestimmungen, Gesundheitskontrollen, Bestimmungen für Pflanzenschutzmittel usw. Muss in englischer oder französischer Sprache angegeben werden.',
                    english: 'Specify here if your goods are subject to certain restrictions, e.g. quarantine regulations, health checks, provisions for plant protection products, etc. Must be provided in English or French.',
                ),
            ),
            self::PermitNumbers => new ConfigurationField(
                name: $this->value,
                type: ConfigurationFieldType::Textarea,
                label: new TranslatedText(german: 'Nummern der Genehmigungen oder Lizenzen', english: 'Numbers of permits or licences'),
                helpText: new TranslatedText(
                    german: 'Eine Nummer pro Zeile. Diese Angabe ist nur in Ausnahmefällen nötig und kann im Allgemeinen ignoriert werden.',
                    english: 'One number per line. This specification is only necessary in exceptional cases and can usually be ignored.',
                ),
            ),
            self::CertificateNumbers => new ConfigurationField(
                name: $this->value,
                type: ConfigurationFieldType::Textarea,
                label: new TranslatedText(german: 'Nummern der Bescheinigungen', english: 'Numbers of certificates'),
                helpText: new TranslatedText(
                    german: 'Eine Nummer pro Zeile. Diese Angabe ist nur in Ausnahmefällen nötig und kann im Allgemeinen ignoriert werden.',
                    english: 'One number per line. This specification is only necessary in exceptional cases and can usually be ignored.',
                ),
            ),
        };
    }
}
