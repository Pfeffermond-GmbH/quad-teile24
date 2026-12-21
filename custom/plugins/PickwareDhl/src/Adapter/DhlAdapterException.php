<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Adapter;

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\MoneyBundle\Currency;
use Pickware\MoneyBundle\CurrencyConverterException;
use function Pickware\PhpStandardLibrary\Language\makeSentence;
use Pickware\PickwareDhl\Api\DhlApiClientException;
use Pickware\PickwareDhl\Api\ReturnShipmentOrder;
use Pickware\PickwareDhl\DhlException;
use Pickware\PickwareDhl\DhlHelpcenterArticle;
use Pickware\ShippingBundle\Carrier\CarrierAddressField;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\ErrorLinks\HelpcenterArticle;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;
use Pickware\ShippingBundle\OrderDocumentTransmission\TransmittedOrderDocument;
use Pickware\ShippingBundle\Parcel\ParcelItem;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlAdapterException extends DhlException
{
    public static function customsValuesCouldNotBeConverted(
        CurrencyConverterException $currencyConverterException,
    ): self {
        $supportedCurrencies = implode(', ', ReturnShipmentOrder::SUPPORTED_CURRENCY_CODES_FOR_CUSTOMS);

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Customs values could not be converted',
                'de' => 'Zollwerte konnten nicht umgerechnet werden',
            ],
            'detail' => [
                'en' => sprintf(
                    'For returns, DHL only accepts customs values in %s. The customs values could not be converted: '
                        . '\'%s\' Check the currency in Settings > Currencies.',
                    $supportedCurrencies,
                    makeSentence($currencyConverterException->getMessage()),
                ),
                'de' => sprintf(
                    'Für Retouren nimmt DHL nur Zollwerte in %s an. Die Zollwerte konnten nicht umgerechnet werden: '
                        . '\'%s\' Prüfe die Währung unter Einstellungen > Währungen.',
                    $supportedCurrencies,
                    makeSentence($currencyConverterException->getMessage()),
                ),
            ],
            'meta' => [
                'reason' => $currencyConverterException->getMessage(),
            ],
        ]), $currencyConverterException);
    }

    public static function invalidProductCode(string $productCode): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();
        $links = ShippingErrorLinks::create(
            administrationPage: $shippingMethodsPage,
            helpcenterArticle: DhlHelpcenterArticle::shippingMethodProducts(),
        );

        if ($productCode === '') {
            return new self(new LocalizableJsonApiError([
                'title' => [
                    'en' => 'No DHL product selected',
                    'de' => 'Kein DHL-Produkt ausgewählt',
                ],
                'detail' => [
                    'en' => sprintf(
                        'No DHL product is selected. Select one in the field "Product" of the shipping method in %s or '
                            . 'when creating the label.',
                        $shippingMethodsPage->getLocation()->getEnglish(),
                    ),
                    'de' => sprintf(
                        'Es ist kein DHL-Produkt ausgewählt. Wähle eines im Feld „Produkt“ der Versandart unter %s '
                            . 'oder beim Erstellen des Etiketts.',
                        $shippingMethodsPage->getLocation()->getGerman(),
                    ),
                ],
                'links' => $links,
            ]));
        }

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Unknown DHL product',
                'de' => 'Unbekanntes DHL-Produkt',
            ],
            'detail' => [
                'en' => sprintf(
                    'The product \'%s\' is not a valid DHL product. Select a different one in the field "Product" of '
                        . 'the shipping method in %s or when creating the label.',
                    $productCode,
                    $shippingMethodsPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Das Produkt \'%s\' ist kein gültiges DHL-Produkt. Wähle ein anderes im Feld „Produkt“ der '
                        . 'Versandart unter %s oder beim Erstellen des Etiketts.',
                    $productCode,
                    $shippingMethodsPage->getLocation()->getGerman(),
                ),
            ],
            'links' => $links,
            'meta' => [
                'productCode' => $productCode,
            ],
        ]));
    }

    public static function parcelConnectNoLongerAvailable(): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Product no longer available',
                'de' => 'Produkt nicht mehr verfügbar',
            ],
            'detail' => [
                'en' => sprintf(
                    'DHL no longer offers the product "Parcel Connect". Select a different one in the field "Product" '
                        . 'of the shipping method in %s or when creating the label.',
                    $shippingMethodsPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'DHL bietet das Produkt „Paket Connect“ nicht mehr an. Wähle ein anderes im Feld „Produkt“ der '
                        . 'Versandart unter %s oder beim Erstellen des Etiketts.',
                    $shippingMethodsPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $shippingMethodsPage,
                helpcenterArticle: DhlHelpcenterArticle::shippingMethodProducts(),
            ),
        ]));
    }

    public static function shipmentBlueprintHasNoParcels(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Shipment has no parcels',
                'de' => 'Sendung enthält keine Pakete',
            ],
            'detail' => [
                'en' => 'DHL requires at least one parcel per shipment.',
                'de' => 'DHL verlangt mindestens ein Paket pro Sendung.',
            ],
        ]));
    }

    public static function shipmentConfigIsMissingTermsOfTrade(): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Incoterm missing',
                'de' => 'Incoterm fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'DHL needs an Incoterm for the product "DHL Europaket". Select one in the field "Incoterm" of the '
                        . 'shipping method in %s or when creating the label.',
                    $shippingMethodsPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Für das Produkt „DHL Europaket“ braucht DHL einen Incoterm. Wähle ihn im Feld „Incoterm“ der '
                        . 'Versandart unter %s oder beim Erstellen des Etiketts.',
                    $shippingMethodsPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(administrationPage: $shippingMethodsPage),
        ]));
    }

    public static function shipmentConfigIsMissingDateOfBirthOrInWrongFormat(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Date of birth for Ident-Check invalid',
                'de' => 'Geburtsdatum für Ident-Check ungültig',
            ],
            'detail' => [
                'en' => 'The "Date of birth" for the service "Ident-Check" is not a valid date.',
                'de' => 'Das „Geburtsdatum“ für den Service „Ident-Check“ ist kein gültiges Datum.',
            ],
        ]));
    }

    public static function shipmentConfigHasPreferredDayInWrongFormat(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Preferred day invalid',
                'de' => 'Wunschtag ungültig',
            ],
            'detail' => [
                'en' => 'The "Preferred day" is not a valid date.',
                'de' => 'Der „Wunschtag“ ist kein gültiges Datum.',
            ],
        ]));
    }

    public static function shipmentNotFound(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Shipment not found',
                'de' => 'Sendung nicht gefunden',
            ],
            'detail' => [
                'en' => sprintf('The shipment with ID %s was not found.', $shipmentId),
                'de' => sprintf('Die Sendung mit der ID %s konnte nicht gefunden werden.', $shipmentId),
            ],
            'meta' => [
                'shipmentId' => $shipmentId,
            ],
        ]));
    }

    public static function orderRequiresExportDeclaration(float $maxCustomsValue): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Customs value too high for DHL Warenpost International',
                'de' => 'Zollwert zu hoch für DHL Warenpost International',
            ],
            'detail' => [
                'en' => sprintf(
                    'This parcel requires an export declaration because its customs value exceeds €%s. Select '
                        . '"DHL Paket International" when creating the label.',
                    $maxCustomsValue,
                ),
                'de' => sprintf(
                    'Dieses Paket braucht eine Exportanmeldung, weil sein Zollwert über %s € liegt. Wähle beim '
                        . 'Erstellen des Etiketts „DHL Paket International“.',
                    $maxCustomsValue,
                ),
            ],
            'meta' => [
                'maxCustomsValue' => $maxCustomsValue,
            ],
        ]));
    }

    public static function orderDocumentsRequirePaperlessCustoms(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Documents cannot be transmitted',
                'de' => 'Dokumente können nicht übertragen werden',
            ],
            'detail' => [
                'en' => 'DHL only accepts order documents with paperless customs. When creating the label, choose '
                    . '"Paperless by uploading own commercial invoice" under "Customs clearance", or remove the '
                    . 'documents in the "Documents" tab.',
                'de' => 'DHL nimmt Dokumente der Bestellung nur mit papierloser Verzollung entgegen. Wähle beim '
                    . 'Erstellen des Etiketts unter „Zollabwicklung“ „Papierlos durch Hochladen der eigenen '
                    . 'Handelsrechnung“ oder entferne die Dokumente im Tab „Dokumente“.',
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::paperlessCustoms()),
        ]));
    }

    public static function paperlessCustomsRequiresOrderDocument(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Document for paperless customs missing',
                'de' => 'Dokument für papierlose Verzollung fehlt',
            ],
            'detail' => [
                'en' => 'The customs clearance "Paperless by uploading own commercial invoice" requires a customs '
                    . 'document or commercial invoice of the order in the "Documents" tab. Otherwise choose "Customs '
                    . 'declaration (CN23) to print".',
                'de' => 'Die Zollabwicklung „Papierlos durch Hochladen der eigenen Handelsrechnung“ verlangt im Tab '
                    . '„Dokumente“ ein Zolldokument oder eine Handelsrechnung der Bestellung. Wähle sonst '
                    . '„Zollinhaltserklärung (CN23) zum Ausdrucken“.',
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::paperlessCustoms()),
        ]));
    }

    public static function tooManyOrderDocuments(int $maxOrderDocumentCount): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Too many documents',
                'de' => 'Zu viele Dokumente',
            ],
            'detail' => [
                'en' => sprintf(
                    'DHL accepts at most %d document per shipment.',
                    $maxOrderDocumentCount,
                ),
                'de' => sprintf(
                    'DHL nimmt höchstens %d Dokument pro Sendung entgegen.',
                    $maxOrderDocumentCount,
                ),
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::paperlessCustoms()),
            'meta' => ['maxOrderDocumentCount' => $maxOrderDocumentCount],
        ]));
    }

    public static function orderDocumentTypeNotTransmittable(TransmittedOrderDocument $orderDocument): self
    {
        $documentTypeName = $orderDocument->getDocumentTypeName();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Document type not supported',
                'de' => 'Dokumenttyp nicht unterstützt',
            ],
            'detail' => [
                'en' => sprintf(
                    'Documents of the type "%s" cannot be transmitted to DHL.',
                    $documentTypeName->getEnglish(),
                ),
                'de' => sprintf(
                    'Dokumente vom Typ „%s“ können nicht an DHL übertragen werden.',
                    $documentTypeName->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::paperlessCustoms()),
            'meta' => ['documentTypeTechnicalName' => $orderDocument->getDocumentTypeTechnicalName()],
        ]));
    }

    public static function orderDocumentUploadFailed(string $fileName, DhlApiClientException $uploadException): self
    {
        $dhlError = LocalizableJsonApiError::createFromJsonApiError($uploadException->serializeToJsonApiError());

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Document could not be transmitted to DHL',
                'de' => 'Dokument konnte nicht an DHL übertragen werden',
            ],
            'detail' => [
                'en' => sprintf(
                    'The document \'%s\' could not be transmitted to DHL. Remove it in the "Documents" tab or try '
                        . 'again. %s',
                    $fileName,
                    $dhlError->localize(['en'])->getDetail(),
                ),
                'de' => sprintf(
                    'Das Dokument \'%s\' konnte nicht an DHL übertragen werden. Entferne es im Tab „Dokumente“ oder '
                        . 'versuche es erneut. %s',
                    $fileName,
                    $dhlError->localize(['de'])->getDetail(),
                ),
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::paperlessCustoms()),
            'meta' => ['fileName' => $fileName],
        ]), $uploadException);
    }

    public static function customsInformationMissingTotalValue(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Customs value of the parcel missing',
                'de' => 'Zollwert des Pakets fehlt',
            ],
            'detail' => [
                'en' => 'DHL requires a customs value for every item in the parcel.',
                'de' => 'DHL verlangt für jeden Artikel im Paket einen Zollwert.',
            ],
        ]));
    }

    public static function parcelTotalWeightIsUndefined(): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Parcel weight cannot be determined',
                'de' => 'Paketgewicht kann nicht ermittelt werden',
            ],
            'detail' => [
                'en' => sprintf(
                    'The parcel has at least one item without a weight. Enter the "Total weight" when creating the '
                        . 'label, or set a "Fallback package weight" in the shipping method in %s.',
                    $shippingMethodsPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Das Paket enthält mindestens einen Artikel ohne Gewicht. Gib beim Erstellen des Etiketts das '
                        . '„Gesamtgewicht“ an oder hinterlege ein „Fallback-Paketgewicht“ in der Versandart unter %s.',
                    $shippingMethodsPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $shippingMethodsPage,
                helpcenterArticle: DhlHelpcenterArticle::fallbackParcelWeight(),
            ),
        ]));
    }

    /**
     * @param string $addressOwner The owner of the address (i.e. 'receiver' or 'sender')
     */
    public static function missingAddressProperty(string $addressOwner, string $addressPropertyName): self
    {
        $addressField = match ($addressPropertyName) {
            'zipCode' => CarrierAddressField::ZipCode,
            'city' => CarrierAddressField::City,
            'country' => CarrierAddressField::Country,
            default => null,
        };
        $propertyLabel = match (true) {
            $addressPropertyName === 'name, company or address addition' => new TranslatedText(
                german: 'Name, Firma oder Adresszusatz',
                english: 'name, company or address addition',
            ),
            $addressField !== null => new TranslatedText(
                german: $addressField->getLabel()->getGerman(),
                english: lcfirst($addressField->getLabel()->getEnglish()),
            ),
            default => new TranslatedText(german: $addressPropertyName, english: $addressPropertyName),
        };
        $meta = [
            'addressOwner' => $addressOwner,
            'addressPropertyName' => $addressPropertyName,
        ];

        if ($addressOwner !== 'sender') {
            return new self(new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Delivery address incomplete',
                    'de' => 'Lieferadresse unvollständig',
                ],
                'detail' => [
                    'en' => sprintf(
                        'The delivery address is missing the %s.',
                        $propertyLabel->getEnglish(),
                    ),
                    'de' => sprintf(
                        'In der Lieferadresse fehlt: %s.',
                        $propertyLabel->getGerman(),
                    ),
                ],
                'meta' => $meta,
            ]));
        }

        $commonShippingLabelSettingsPage = AdministrationPage::commonShippingLabelSettings();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Sender address incomplete',
                'de' => 'Absenderadresse unvollständig',
            ],
            'detail' => [
                'en' => sprintf(
                    'The sender address is missing the %s. The default sender address is in %s.',
                    $propertyLabel->getEnglish(),
                    $commonShippingLabelSettingsPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'In der Absenderadresse fehlt: %s. Die Standardabsenderadresse steht unter %s.',
                    $propertyLabel->getGerman(),
                    $commonShippingLabelSettingsPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $commonShippingLabelSettingsPage,
                helpcenterArticle: match ($addressPropertyName) {
                    'country' => DhlHelpcenterArticle::senderAddress(),
                    default => DhlHelpcenterArticle::senderAddressMissingName(),
                },
            ),
            'meta' => $meta,
        ]));
    }

    public static function returnSenderAddressMissingCountry(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Country of the sender address missing',
                'de' => 'Land der Absenderadresse fehlt',
            ],
            'detail' => [
                'en' => 'The sender address of the return has no country.',
                'de' => 'Die Absenderadresse der Retoure hat kein Land.',
            ],
        ]));
    }

    public static function shipmentHasNoCancellableLabel(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'No label to cancel',
                'de' => 'Kein Etikett zum Stornieren',
            ],
            'detail' => [
                'en' => 'The shipment has no DHL shipping label that can be cancelled.',
                'de' => 'Die Sendung hat kein DHL-Versandetikett, das storniert werden kann.',
            ],
        ]));
    }

    public static function labelCancellationRejected(string $dhlErrorMessage): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Cancellation rejected by DHL',
                'de' => 'Stornierung von DHL abgelehnt',
            ],
            'detail' => [
                'en' => sprintf(
                    'DHL rejected the cancellation of the label: \'%s\' A possible cause is that the DHL end-of-day '
                        . 'closing has already taken place.',
                    makeSentence(rtrim($dhlErrorMessage)),
                ),
                'de' => sprintf(
                    'DHL hat die Stornierung des Etiketts abgelehnt: \'%s\' Eine mögliche Ursache ist, dass der '
                        . 'DHL-Tagesabschluss bereits erfolgt ist.',
                    makeSentence(rtrim($dhlErrorMessage)),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                helpcenterArticle: DhlHelpcenterArticle::cancellationAfterEndOfDayReport(),
            ),
        ]));
    }

    public static function missingCustomsValueForParcelItem(ParcelItem $item): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Customs value of an item missing',
                'de' => 'Zollwert eines Artikels fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'The item \'%s\' has no customs value.',
                    $item->getName(),
                ),
                'de' => sprintf(
                    'Für den Artikel \'%s\' ist kein Zollwert hinterlegt.',
                    $item->getName(),
                ),
            ],
            'meta' => [
                'parcelItemName' => $item->getName(),
            ],
        ]));
    }

    public static function customsValueGivenInUnsupportedCurrency(ParcelItem $item, Currency $currency): self
    {
        $supportedCurrencies = implode(', ', ReturnShipmentOrder::SUPPORTED_CURRENCY_CODES_FOR_CUSTOMS);

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Unsupported currency for customs value',
                'de' => 'Nicht unterstützte Währung für Zollwert',
            ],
            'detail' => [
                'en' => sprintf(
                    'The customs value of the item \'%s\' is given in \'%s\'. For returns, DHL only accepts customs '
                        . 'values in %s.',
                    $item->getName(),
                    $currency->getIsoCode(),
                    $supportedCurrencies,
                ),
                'de' => sprintf(
                    'Der Zollwert des Artikels \'%s\' ist in \'%s\' angegeben. Für Retouren nimmt DHL nur Zollwerte in '
                        . '%s an.',
                    $item->getName(),
                    $currency->getIsoCode(),
                    $supportedCurrencies,
                ),
            ],
            'meta' => [
                'parcelItemName' => $item->getName(),
                'currencyIsoCode' => $currency->getIsoCode(),
            ],
        ]));
    }

    public static function missingWeightForParcelItem(ParcelItem $item): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Weight of an item missing',
                'de' => 'Gewicht eines Artikels fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'The item \'%s\' has no weight.',
                    $item->getName(),
                ),
                'de' => sprintf(
                    'Für den Artikel \'%s\' ist kein Gewicht hinterlegt.',
                    $item->getName(),
                ),
            ],
            'meta' => [
                'parcelItemName' => $item->getName(),
            ],
        ]));
    }

    public static function missingCountryOfOriginForParcelItem(ParcelItem $item): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Country of origin of an item missing',
                'de' => 'Herkunftsland eines Artikels fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'The item \'%s\' has no country of origin.',
                    $item->getName(),
                ),
                'de' => sprintf(
                    'Für den Artikel \'%s\' ist kein Herkunftsland hinterlegt.',
                    $item->getName(),
                ),
            ],
            'meta' => [
                'parcelItemName' => $item->getName(),
            ],
        ]));
    }

    public static function typeOfShipmentMissing(): self
    {
        $commonShippingLabelSettings = AdministrationPage::commonShippingLabelSettings();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Type of shipment missing',
                'de' => 'Art der Sendung fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'The type of shipment for the export documents is missing. Select it when creating the shipping '
                        . 'label, or set a default in the field "Type of shipment" in %s.',
                    $commonShippingLabelSettings->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Für die Exportdokumente fehlt die Art der Sendung. Wähle sie beim Erstellen des Versandetiketts '
                        . 'aus oder lege im Feld „Art der Sendung“ unter %s eine Voreinstellung fest.',
                    $commonShippingLabelSettings->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $commonShippingLabelSettings,
                helpcenterArticle: new HelpcenterArticle(
                    germanUrl: 'https://help.pickware.com/de/articles/659293-welche-allgemeinen-einstellungen-fur-versandlabel-gibt-es#h_01J1PWE6R0BE98S8MK99C690T2',
                    englishUrl: 'https://help.pickware.com/en/articles/659293-what-general-settings-are-available-for-shipping-labels#h_01J1PWE6R0BE98S8MK99C690T2',
                ),
            ),
        ]));
    }

    public static function cashOnDeliveryAmountMissing(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Cash on delivery amount missing',
                'de' => 'Nachnahmebetrag fehlt',
            ],
            'detail' => [
                'en' => 'The service "Cash on delivery" requires a "Cash on delivery amount".',
                'de' => 'Der Service „Nachnahme“ verlangt einen „Nachnahmebetrag“.',
            ],
        ]));
    }

    public static function countryNotSupported(string $countryIso): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Country not supported',
                'de' => 'Land nicht unterstützt',
            ],
            'detail' => [
                'en' => sprintf('DHL does not ship to or from the country \'%s\'.', $countryIso),
                'de' => sprintf('DHL versendet nicht in das oder aus dem Land \'%s\'.', $countryIso),
            ],
            'meta' => [
                'countryIso' => $countryIso,
            ],
        ]));
    }

    public static function packstationNumberInvalid(string $packstationNumber): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Packstation number invalid',
                'de' => 'Packstation-Nummer ungültig',
            ],
            'detail' => [
                'en' => sprintf(
                    'The Packstation number \'%s\' in the "House number" field of the delivery address is not a number between 100 and 999.',
                    $packstationNumber,
                ),
                'de' => sprintf(
                    'Die Packstation-Nummer \'%s\' im Feld „Hausnummer“ der Lieferadresse ist keine Zahl zwischen 100 und 999.',
                    $packstationNumber,
                ),
            ],
            'meta' => [
                'packstationNumber' => $packstationNumber,
            ],
        ]));
    }

    public static function postOfficeNumberInvalid(string $postOfficeNumber): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Post office number invalid',
                'de' => 'Filialnummer ungültig',
            ],
            'detail' => [
                'en' => sprintf(
                    'The post office number \'%s\' in the "House number" field of the delivery address is not a number between 401 and 999.',
                    $postOfficeNumber,
                ),
                'de' => sprintf(
                    'Die Filialnummer \'%s\' im Feld „Hausnummer“ der Lieferadresse ist keine Zahl zwischen 401 und 999.',
                    $postOfficeNumber,
                ),
            ],
            'meta' => [
                'postOfficeNumber' => $postOfficeNumber,
            ],
        ]));
    }

    public static function identCheckIncomplete(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Ident-Check incomplete',
                'de' => 'Ident-Check unvollständig',
            ],
            'detail' => [
                'en' => 'The service "Ident-Check" requires a "First name", a "Surname" and a "Minimum age of recipient" or a "Date of birth".',
                'de' => 'Der Service „Ident-Check“ verlangt einen „Vornamen“, einen „Nachnamen“ und ein „Mindestalter des Empfängers“ oder ein „Geburtsdatum“.',
            ],
        ]));
    }

    public static function serviceValueTooLong(TranslatedText $serviceLabel, int $maxLength, int $actualLength): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Value too long',
                'de' => 'Angabe zu lang',
            ],
            'detail' => [
                'en' => sprintf(
                    'DHL allows at most %d characters for "%s". It has %d characters.',
                    $maxLength,
                    $serviceLabel->getEnglish(),
                    $actualLength,
                ),
                'de' => sprintf(
                    'DHL erlaubt für „%s“ höchstens %d Zeichen. Es sind %d Zeichen.',
                    $serviceLabel->getGerman(),
                    $maxLength,
                    $actualLength,
                ),
            ],
        ]));
    }
}
