<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Config;

use Pickware\AiBundle\Mcp\Setting\AbstractSystemConfigMcpSettingProvider;
use Pickware\AiBundle\Mcp\Setting\McpSetting;
use Pickware\AiBundle\Mcp\Setting\McpSettingArea;
use Pickware\AiBundle\Mcp\Setting\McpSettingOption;
use Pickware\AiBundle\Mcp\Setting\McpSettingScope;
use Pickware\AiBundle\Mcp\Setting\McpSettingType;
use Pickware\DalBundle\Translation;
use Shopware\Core\Checkout\Payment\PaymentMethodDefinition;

class CommonShippingConfigMcpSettingProvider extends AbstractSystemConfigMcpSettingProvider
{
    public function getSettings(): array
    {
        $shipping = new McpSettingArea(new Translation(german: 'Versand', english: 'Shipping'));
        $key = fn(string $name) => CommonShippingConfig::CONFIG_DOMAIN . '.' . $name;
        $senderAddress = new McpSettingArea(new Translation(german: 'Absenderadresse', english: 'Sender address'), parent: $shipping);
        $senderAddressDescription = 'One part of the default sender address on shipping labels, which stores street, house number, zip code and city in separate settings, so a street setting takes the street name without its house number; a shipping method can use an alternative sender address instead.';
        $customs = new McpSettingArea(new Translation(german: 'Zollinformationen für Exportdokumente', english: 'Customs information for export documents'), parent: $shipping);

        return [
            new McpSetting(
                key: $key('cashOnDeliveryPaymentMethodIds'),
                area: new McpSettingArea(new Translation(german: 'Allgemein', english: 'General'), parent: $shipping),
                label: new Translation(german: 'Nachnahme-Zahlungsarten', english: 'Cash on delivery payment methods'),
                description: 'Shipping labels for orders paid with one of these payment methods get the cash on delivery service.',
                type: McpSettingType::EntityReferenceList,
                scope: McpSettingScope::SalesChannel,
                entityName: PaymentMethodDefinition::ENTITY_NAME,
            ),
            new McpSetting(
                key: $key('senderAddressFirstName'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Vorname', english: 'Sender address: First name'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressLastName'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Nachname', english: 'Sender address: Last name'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressCompany'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Firma', english: 'Sender address: Company'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressDepartment'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Abteilung', english: 'Sender address: Department'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressPhone'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Telefonnummer', english: 'Sender address: Phone'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressEmail'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: E-Mail-Adresse', english: 'Sender address: Email address'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressAddressAddition'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Adresszusatz', english: 'Sender address: Address addition'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressStreet'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Straße', english: 'Sender address: Street'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressHouseNumber'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Hausnummer', english: 'Sender address: House number'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressZipCode'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Postleitzahl', english: 'Sender address: Zip code'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressCity'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Ort', english: 'Sender address: City'),
                description: $senderAddressDescription,
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressStateIso'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Bundesstaat/-land (Kürzel)', english: 'Sender address: State code'),
                description: 'ISO code of the country and the state separated by a hyphen, such as US-NY.',
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('senderAddressCountryIso'),
                area: $senderAddress,
                label: new Translation(german: 'Absenderadresse: Land', english: 'Sender address: Country'),
                description: 'Two-letter ISO code of the country, such as DE.',
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('prioritizeProductCustomsValueForParcelItemCustomsValue'),
                area: $customs,
                label: new Translation(german: 'Konfigurierter Zollwert statt Preis der Bestellposition priorisieren', english: 'Use the customs value instead of the item price'),
                description: 'Whether export documents take the customs value of an order item from the customs value configured at the product first, and use the price of the order item only when the product has none.',
                type: McpSettingType::Boolean,
                scope: McpSettingScope::SalesChannel,
                defaultValue: false,
            ),
            new McpSetting(
                key: $key('customsInformationTypeOfShipment'),
                area: $customs,
                label: new Translation(german: 'Art der Sendung', english: 'Type of shipment'),
                description: 'Field (10) of the customs declaration CN 23. Online shops usually ship goods for sale.',
                type: McpSettingType::SingleSelect,
                scope: McpSettingScope::SalesChannel,
                options: [
                    new McpSettingOption('gift', new Translation(german: 'Geschenk', english: 'Gift')),
                    new McpSettingOption('documents', new Translation(german: 'Dokumente', english: 'Documents')),
                    new McpSettingOption('commercial-sample', new Translation(german: 'Warenmuster', english: 'Commercial sample')),
                    new McpSettingOption('sale-of-goods', new Translation(german: 'Handelsware', english: 'Sale of goods')),
                    new McpSettingOption('returned-goods', new Translation(german: 'Warenrücksendung', english: 'Returned goods')),
                    new McpSettingOption('other', new Translation(german: 'Sonstiges', english: 'Other')),
                ],
                nullable: true,
            ),
            new McpSetting(
                key: $key('customsInformationExplanation'),
                area: $customs,
                label: new Translation(german: 'Beschreibung der Sendung (wenn Art der Sendung "Sonstiges" ist)', english: 'Explanation of the shipment'),
                description: 'Required when the type of shipment is `other`; in English or French.',
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
            new McpSetting(
                key: $key('customsInformationOfficeOfOrigin'),
                area: $customs,
                label: new Translation(german: 'Einlieferungsstelle', english: 'Office of origin'),
                description: 'Name of the post office where the parcels are handed in.',
                type: McpSettingType::Text,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
        ];
    }
}
