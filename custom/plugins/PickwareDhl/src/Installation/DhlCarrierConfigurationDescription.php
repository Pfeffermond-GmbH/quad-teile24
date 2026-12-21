<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Installation;

use Pickware\PickwareDhl\Api\DhlPrintFormat;
use Pickware\ShippingBundle\CarrierConfiguration\Description\CarrierConfigurationDescription;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationAction;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationField;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldOption;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldPlacement;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldType;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationGroup;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationGroupCollapsing;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\CustomsInformation\CarrierCustomsInformationField;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlCarrierConfigurationDescription extends CarrierConfigurationDescription
{
    public const ACTION_FETCH_CONTRACT_DATA = 'fetchContractData';
    public const ACTION_FETCH_RETURN_RECEIVERS = 'fetchReturnReceivers';

    public function __construct()
    {
        parent::__construct([
            new ConfigurationGroup(
                name: 'credentials',
                label: new TranslatedText(german: 'Zugangsdaten DHL Geschäftskundenportal', english: 'DHL Business Customer Portal credentials'),
                description: new TranslatedText(
                    german: 'Noch kein DHL-Geschäftskunde? [Registriere dich hier](https://www.dhl.de/de/geschaeftskunden/paket/kunde-werden/angebot-dhl-geschaeftskunden-online/onlinevertrag.html?source=pickware).',
                    english: 'Not a DHL business customer yet? [Register here](https://www.dhl.de/en/geschaeftskunden/paket/kunde-werden/angebot-dhl-geschaeftskunden-online/onlinevertrag.html?source=pickware).',
                ),
                fields: [
                    new ConfigurationField(
                        name: 'username',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Benutzername', english: 'Username'),
                        required: true,
                        helpText: new TranslatedText(
                            german: 'Dein Benutzername für das DHL Geschäftskundenportal. Bitte teste deine Zugangsdaten, indem du dich damit unter www.dhl-geschaeftskundenportal.de anmeldest. Weitere Information findest du in der Dokumentation. Wenn du den Testing-Webservice von DHL verwendest, musst du hier die Entwickler-ID deines DHL-Entwickler-Portal-Accounts angeben. Die Entwickler-ID findest du im DHL-Entwickler-Portal unter "Konto".',
                            english: 'The username for the DHL Business Customer Portal. Please test your account by logging into www.dhl-geschaeftskundenportal.de! For further information please refer to the documentation. In case you are using the testing webservice you need to enter the Developer-ID of your DHL developer portal account. The Developer-ID can be found in the DHL developer portal under "Account".',
                        ),
                    ),
                    new ConfigurationField(
                        name: 'password',
                        type: ConfigurationFieldType::Password,
                        label: new TranslatedText(german: 'Passwort', english: 'Password'),
                        required: true,
                        helpText: new TranslatedText(
                            german: 'Dein Passwort für das DHL Geschäftskundenportal. Bitte teste deine Zugangsdaten, indem du dich damit unter www.dhl-geschaeftskundenportal.de anmeldest. Weitere Information findest du in der Dokumentation. Wenn du den Testing-Webservice von DHL verwendest, musst du hier das Passwort deines DHL-Entwickler-Portal-Accounts angeben.',
                            english: 'The password for the DHL Business Customer Portal. Please test your account by logging into www.dhl-geschaeftskundenportal.de! For further information please refer to the documentation. In case you are using the testing webservice you need to enter the password of your DHL developer portal account.',
                        ),
                    ),
                    new ConfigurationField(
                        name: 'useTestingEndpoint',
                        type: ConfigurationFieldType::Boolean,
                        label: new TranslatedText(german: 'Nutze Testing-Webservice', english: 'Use testing webservice'),
                        helpText: new TranslatedText(
                            german: 'Nutze den Testing-Webservice von DHL anstatt den Productive-Webservice. In diesem Fall musst du oben die Zugangsdaten zu deinem DHL-Entwickler-Portal-Account angeben.',
                            english: 'Use the DHL testing web service instead of the productive web service. This requires you to enter the login data of your DHL developer portal account above.',
                        ),
                        placement: ConfigurationFieldPlacement::Actions,
                    ),
                ],
                actions: [ConfigurationAction::checkCredentials()],
            ),
            new ConfigurationGroup(
                name: 'contract',
                label: new TranslatedText(german: 'Vertragsinformationen', english: 'Contract information'),
                description: new TranslatedText(
                    german: 'Übernimm die Kundennummer und die Abrechnungsnummern aus dem DHL Geschäftskundenportal.',
                    english: 'Import the customer number and the billing numbers from the DHL Business Customer Portal.',
                ),
                fields: [
                    new ConfigurationField(
                        name: 'customerNumber',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Kundennummer (EKP)', english: 'Customer number (EKP)'),
                        placeholder: new TranslatedText(german: 'Kundennummer (10-stellig)', english: 'Customer number (10-digits)'),
                        maxLength: 10,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberV01PAK',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Paket', english: 'Billing number DHL Paket'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberV53WPAK',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Paket International', english: 'Billing number DHL Paket International'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberV54EPAK',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Europaket', english: 'Billing number DHL Europaket'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberV62KP',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Kleinpaket', english: 'Billing number DHL Kleinpaket'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberV66WPI',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Warenpost International', english: 'Billing number DHL Warenpost International'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                    new ConfigurationField(
                        name: 'billingNumberdhlRetoure',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Abrechnungsnummer DHL Retoure (Beilegeretoure)', english: 'Billing number DHL Retoure (Enclosed return)'),
                        placeholder: new TranslatedText(german: 'Abrechnungsnummer (14-stellig)', english: 'Billing number (14-digits)'),
                        maxLength: 14,
                    ),
                ],
                actions: [
                    new ConfigurationAction(
                        self::ACTION_FETCH_CONTRACT_DATA,
                        new TranslatedText(german: 'Vertragsdaten abrufen', english: 'Retrieve contract data'),
                    ),
                ],
                collapsing: ConfigurationGroupCollapsing::Collapsed,
            ),
            new ConfigurationGroup(
                name: 'returnReceivers',
                label: new TranslatedText(german: 'Retourenempfänger', english: 'Return recipients'),
                description: new TranslatedText(
                    german: 'Die IDs ("Receiver Id") deiner Retourenempfänger je Land, z.B. "deu". Übernimm sie aus dem DHL Geschäftskundenportal oder trage sie von Hand ein.',
                    english: 'The IDs ("Receiver Id") of your return recipients per country, e.g. "deu". Import them from the DHL Business Customer Portal or enter them manually.',
                ),
                fields: array_map(
                    fn(string $isoCode, TranslatedText $countryName) => new ConfigurationField(
                        name: 'returnReceiver' . $isoCode,
                        type: ConfigurationFieldType::Text,
                        label: $countryName,
                    ),
                    array_keys(self::getReturnReceiverCountryNames()),
                    self::getReturnReceiverCountryNames(),
                ),
                actions: [
                    new ConfigurationAction(
                        self::ACTION_FETCH_RETURN_RECEIVERS,
                        new TranslatedText(german: 'Retourenempfänger abrufen', english: 'Retrieve return recipients'),
                    ),
                ],
                columns: 4,
                collapsing: ConfigurationGroupCollapsing::Collapsed,
                showsOnlyFilledFields: true,
            ),
            new ConfigurationGroup(
                name: 'preferredDelivery',
                label: new TranslatedText(german: 'Wunschservices', english: 'Preferred delivery'),
                fields: [
                    new ConfigurationField(
                        name: 'googleMapsApiKey',
                        type: ConfigurationFieldType::Password,
                        label: new TranslatedText(german: 'Google Maps API Key', english: 'Google Maps API Key'),
                        helpText: new TranslatedText(
                            german: 'Hilfestellungen zum Einrichten deines API-Keys findest du im Pickware Helpcenter.',
                            english: 'You can find help with configuring your API key in the Pickware Helpcenter.',
                        ),
                    ),
                    new ConfigurationField(
                        name: 'lastOrderTime',
                        type: ConfigurationFieldType::Time,
                        label: new TranslatedText(german: 'Letzter Bestellzeitpunkt', english: 'Last order time'),
                        helpText: new TranslatedText(
                            german: 'Der Zeitpunkt ab dem die Wunschservices eingehende Bestellungen behandeln, als würden diese am nächsten Tag eingehen.',
                            english: 'The time after which the preferred delivery treats incoming orders as if they would be incoming on the next day.',
                        ),
                    ),
                    new ConfigurationField(
                        name: 'excludedDeliveryDays',
                        type: ConfigurationFieldType::MultiSelect,
                        label: new TranslatedText(german: 'Ausgeschlossene Liefertage', english: 'Excluded delivery days'),
                        helpText: new TranslatedText(
                            german: 'Tage an denen die Lieferung ausgeschlossen ist und damit nicht für den Wunschtag zur Auswahl stehen.',
                            english: 'The days on which the delivery is not possible and thus are not eligible for selection for the preferred day.',
                        ),
                        options: [
                            new ConfigurationFieldOption('1', new TranslatedText(german: 'Montag', english: 'Monday')),
                            new ConfigurationFieldOption('2', new TranslatedText(german: 'Dienstag', english: 'Tuesday')),
                            new ConfigurationFieldOption('3', new TranslatedText(german: 'Mittwoch', english: 'Wednesday')),
                            new ConfigurationFieldOption('4', new TranslatedText(german: 'Donnerstag', english: 'Thursday')),
                            new ConfigurationFieldOption('5', new TranslatedText(german: 'Freitag', english: 'Friday')),
                            new ConfigurationFieldOption('6', new TranslatedText(german: 'Samstag', english: 'Saturday')),
                        ],
                    ),
                ],
                collapsing: ConfigurationGroupCollapsing::Collapsed,
            ),
            new ConfigurationGroup(
                name: 'bankTransfer',
                label: new TranslatedText(german: 'Kontodaten', english: 'Bank account data'),
                description: new TranslatedText(
                    german: 'Diese Daten werden benötigt, um Zahlungen per Nachnahme auf das richtige Konto zu leiten. Nutze im Verwendungszweck und in der Kundenreferenz den Platzhalter {{ customerReference }}, um die Kundenreferenznummer des Paketes einzufügen.',
                    english: 'This data is needed to direct cash on delivery payments to the correct bank account. You can use the placeholder {{ customerReference }} in the purpose of use and the customer reference to insert the customer reference number of the package.',
                ),
                fields: [
                    new ConfigurationField(
                        name: 'bankTransferDataAccountOwnerName',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Inhaber', english: 'Owner'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataIban',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'IBAN', english: 'IBAN'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataBankName',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Name der Bank', english: 'Name of bank'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataBic',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'BIC', english: 'BIC'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataNote1',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Verwendungszweck (Zeile 1)', english: 'Purpose of use (line 1)'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataNote2',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Verwendungszweck (Zeile 2)', english: 'Purpose of use (line 2)'),
                    ),
                    new ConfigurationField(
                        name: 'bankTransferDataAccountReference',
                        type: ConfigurationFieldType::Text,
                        label: new TranslatedText(german: 'Kundenreferenz', english: 'Customer reference'),
                    ),
                ],
                collapsing: ConfigurationGroupCollapsing::Collapsed,
            ),
            new ConfigurationGroup(
                name: 'labels',
                label: new TranslatedText(german: 'Etiketten', english: 'Labels'),
                fields: [
                    new ConfigurationField(
                        name: 'labelPrintFormat',
                        type: ConfigurationFieldType::SingleSelect,
                        label: new TranslatedText(german: 'Etikettenformat', english: 'Label format'),
                        helpText: new TranslatedText(
                            german: 'Das Format, in dem DHL Versandetiketten und Beilegeretouren erstellt. Ohne Auswahl wird die Einstellung deines DHL-Geschäftskundenportals verwendet und die Etiketten werden immer mit dem Drucker für DIN-A5-Etiketten gedruckt, wie die Laserformate auf DIN-A5-Bögen. DIN A4 und die Thermoformate werden mit dem Drucker gedruckt, den du dem Format in der Versandkonfiguration von Pickware WMS zuweist.',
                            english: 'The format DHL creates shipping labels and enclosed return labels in. Without a selection, the setting of your DHL business customer portal account is used and the labels are always printed with the printer for DIN A5 labels, like the laser formats on DIN A5 sheets. DIN A4 and the thermal formats are printed with the printer you assign to the format in the shipping configuration of Pickware WMS.',
                        ),
                        placeholder: new TranslatedText(german: 'Einstellung des DHL-Geschäftskundenportals, Druck als DIN A5', english: 'Setting of the DHL business customer portal, printed as DIN A5'),
                        options: [
                            new ConfigurationFieldOption(DhlPrintFormat::A4->value, new TranslatedText(german: 'DIN A4', english: 'DIN A4')),
                            new ConfigurationFieldOption(DhlPrintFormat::LaserA5Sheet105x208->value, new TranslatedText(german: 'Laserdrucker: 105 x 208 mm auf DIN-A5-Bogen (910-300-700)', english: 'Laser printer: 105 x 208 mm on DIN A5 sheet (910-300-700)')),
                            new ConfigurationFieldOption(DhlPrintFormat::LaserA5Sheet105x148->value, new TranslatedText(german: 'Laserdrucker: 105 x 148 mm auf DIN-A5-Bogen (910-300-300)', english: 'Laser printer: 105 x 148 mm on DIN A5 sheet (910-300-300)')),
                            new ConfigurationFieldOption(DhlPrintFormat::Thermal103x199->value, new TranslatedText(german: 'Thermodrucker: 103 x 199 mm (910-300-600)', english: 'Thermal printer: 103 x 199 mm (910-300-600)')),
                            new ConfigurationFieldOption(DhlPrintFormat::Thermal103x150->value, new TranslatedText(german: 'Thermodrucker: 103 x 150 mm (910-300-400)', english: 'Thermal printer: 103 x 150 mm (910-300-400)')),
                        ],
                    ),
                ],
                columns: 1,
            ),
            CarrierCustomsInformationField::createConfigurationGroup(
                CarrierCustomsInformationField::PermitNumbers,
                CarrierCustomsInformationField::CertificateNumbers,
            ),
            new ConfigurationGroup(
                name: 'betaFeatures',
                label: new TranslatedText(german: 'DHL-Betafunktionen', english: 'DHL beta features'),
                fields: [
                    new ConfigurationField(
                        name: 'enableBetaFeatures',
                        type: ConfigurationFieldType::Boolean,
                        label: new TranslatedText(german: 'DHL-Betafunktionen aktivieren', english: 'Enable DHL beta features'),
                        helpText: new TranslatedText(
                            german: 'Steuert, ob DHL-Betafunktionen verwendet werden sollen. Eine Übersicht über aktuelle Betafunktionen findest du in unserem Helpcenter. WICHTIG: Für die Nutzung von DHL-Betafunktionen ist es zwingend erforderlich eine Zusatzvereinbarung mit DHL zu unterzeichnen.',
                            english: 'Controls whether DHL beta features should be used. An overview of current beta features can be found in our help center. IMPORTANT: To use DHL beta features, it is mandatory to sign an additional agreement with DHL.',
                        ),
                    ),
                ],
                collapsing: ConfigurationGroupCollapsing::Collapsed,
            ),
        ]);
    }

    /**
     * @return array<string, TranslatedText> keyed by the ISO code that names the field, e.g. `returnReceiverDe`
     */
    private static function getReturnReceiverCountryNames(): array
    {
        return [
            'De' => new TranslatedText(german: 'Deutschland', english: 'Germany'),
            'At' => new TranslatedText(german: 'Österreich', english: 'Austria'),
            'Ch' => new TranslatedText(german: 'Schweiz', english: 'Switzerland'),
            'Be' => new TranslatedText(german: 'Belgien', english: 'Belgium'),
            'Bg' => new TranslatedText(german: 'Bulgarien', english: 'Bulgaria'),
            'Cy' => new TranslatedText(german: 'Zypern', english: 'Cyprus'),
            'Cz' => new TranslatedText(german: 'Tschechien', english: 'Czech republic'),
            'Dk' => new TranslatedText(german: 'Dänemark', english: 'Denmark'),
            'Ee' => new TranslatedText(german: 'Estland', english: 'Estonia'),
            'Es' => new TranslatedText(german: 'Spanien', english: 'Spain'),
            'Fi' => new TranslatedText(german: 'Finnland', english: 'Finland'),
            'Fr' => new TranslatedText(german: 'Frankreich', english: 'France'),
            'Gb' => new TranslatedText(german: 'Großbritannien', english: 'Great Britain'),
            'Gr' => new TranslatedText(german: 'Griechenland', english: 'Greece'),
            'Hu' => new TranslatedText(german: 'Ungarn', english: 'Hungary'),
            'Hr' => new TranslatedText(german: 'Kroatien', english: 'Croatia'),
            'Ie' => new TranslatedText(german: 'Irland', english: 'Ireland'),
            'It' => new TranslatedText(german: 'Italien', english: 'Italy'),
            'Lt' => new TranslatedText(german: 'Litauen', english: 'Lithuania'),
            'Lu' => new TranslatedText(german: 'Luxemburg', english: 'Luxembourg'),
            'Lv' => new TranslatedText(german: 'Lettland', english: 'Latvia'),
            'Mt' => new TranslatedText(german: 'Malta', english: 'Malta'),
            'Nl' => new TranslatedText(german: 'Niederlande', english: 'Netherlands'),
            'Pl' => new TranslatedText(german: 'Polen', english: 'Poland'),
            'Pt' => new TranslatedText(german: 'Portugal', english: 'Portugal'),
            'Ro' => new TranslatedText(german: 'Rumänien', english: 'Romania'),
            'Se' => new TranslatedText(german: 'Schweden', english: 'Sweden'),
            'Si' => new TranslatedText(german: 'Slowenien', english: 'Slovenia'),
            'Sk' => new TranslatedText(german: 'Slowakei', english: 'Slovakia'),
        ];
    }
}
