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

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\ErrorLinks\HelpcenterArticle;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;
use Throwable;

class ShipmentException extends Exception implements JsonApiErrorSerializable
{
    private JsonApiError $jsonApiError;

    public function __construct(JsonApiError $jsonApiError, ?Throwable $previous = null)
    {
        $this->jsonApiError = $jsonApiError;
        parent::__construct($this->jsonApiError->getDetail(), 0, $previous);
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function carrierNotActivated(CarrierEntity $carrier): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Versanddienstleister nicht aktiv',
                'en' => 'Carrier not active',
            ],
            'detail' => [
                'de' => sprintf(
                    '%1$s ist nicht aktiv. Prüfe unter Erweiterungen > Meine Erweiterungen, ob die Erweiterung für %1$s '
                        . 'aktiviert ist, oder wähle einen anderen Versanddienstleister.',
                    $carrier->getName(),
                ),
                'en' => sprintf(
                    '%1$s is not active. Check in Extensions > My extensions whether the extension for %1$s is '
                        . 'activated, or choose another carrier.',
                    $carrier->getName(),
                ),
            ],
        ]));
    }

    public static function carrierDoesNotSupportOrderLessShipments(string $carrierName): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Versanddienstleister unterstützt keine Versandetiketten ohne Bestellung',
                'en' => 'Carrier does not support shipping labels without an order',
            ],
            'detail' => [
                'de' => sprintf(
                    'Mit %s können keine Versandetiketten ohne Bestellung erstellt werden.',
                    $carrierName,
                ),
                'en' => sprintf(
                    '%s cannot create shipping labels without an order.',
                    $carrierName,
                ),
            ],
            'links' => ShippingErrorLinks::create(helpcenterArticle: new HelpcenterArticle(
                germanUrl: 'https://help.pickware.com/de/articles/880260-wie-kann-ich-versandetiketten-und-retourenetiketten-ohne-bestellung-erstellen#h_103fd26ad5',
                englishUrl: 'https://help.pickware.com/en/articles/880260-how-can-i-create-shipping-labels-and-return-labels-without-an-order#h_103fd26ad5',
            )),
        ]));
    }

    public static function carrierNotFound(string $carrierTechnicalName): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Versanddienstleister nicht gefunden',
                'en' => 'Carrier not found',
            ],
            'detail' => [
                'de' => 'Der ausgewählte Versanddienstleister ist nicht installiert. Lade die Seite neu.',
                'en' => 'The selected carrier is not installed. Reload the page.',
            ],
        ]));
    }

    public static function carrierDoesNotSupportReturnShipments(string $carrierTechnicalName): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Versanddienstleister unterstützt keine Retourenetiketten',
                'en' => 'Carrier does not support return labels',
            ],
            'detail' => [
                'de' => 'Mit dem ausgewählten Versanddienstleister können keine Retourenetiketten erstellt werden.',
                'en' => 'The selected carrier cannot create return labels.',
            ],
        ]));
    }

    public static function carrierNotSelected(): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Kein Versanddienstleister ausgewählt',
                'en' => 'No carrier selected',
            ],
            'detail' => [
                'de' => sprintf(
                    'Wähle einen Versanddienstleister aus oder weise der Versandart der Bestellung unter %s einen zu.',
                    $shippingMethodsPage->getLocation()->getGerman(),
                ),
                'en' => sprintf(
                    'Choose a carrier, or assign one to the shipping method of the order in %s.',
                    $shippingMethodsPage->getLocation()->getEnglish(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $shippingMethodsPage,
                helpcenterArticle: new HelpcenterArticle(
                    germanUrl: 'https://help.pickware.com/de/articles/659838-wie-konfiguriere-ich-die-versandarten-damit-automatisch-die-korrekten-produkte-der-versanddienstleister-ausgewahlt-werden#h_01KVERSAND_OHNE_DIENSTLEISTER',
                    englishUrl: 'https://help.pickware.com/en/articles/659838-how-do-i-configure-shipping-methods-so-that-the-correct-carrier-products-are-selected-automatically#h_01KVERSAND_OHNE_DIENSTLEISTER',
                ),
            ),
        ]));
    }

    public static function orderNotFound(string $orderId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Bestellung nicht gefunden',
                'en' => 'Order not found',
            ],
            'detail' => [
                'de' => 'Die Bestellung wurde nicht gefunden. Lade die Seite neu.',
                'en' => 'The order was not found. Reload the page.',
            ],
        ]));
    }

    public static function customerAddressNotFound(string $customerAddressId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Kundenadresse nicht gefunden',
                'en' => 'Customer address not found',
            ],
            'detail' => [
                'de' => 'Die ausgewählte Adresse des Kunden wurde nicht gefunden.',
                'en' => 'The selected address of the customer was not found.',
            ],
        ]));
    }

    public static function merchantLocationNotFound(string $locationId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Standort nicht gefunden',
                'en' => 'Location not found',
            ],
            'detail' => [
                'de' => 'Der ausgewählte Standort wurde nicht gefunden.',
                'en' => 'The selected location was not found.',
            ],
        ]));
    }

    public static function merchantLocationsNotAvailable(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Standorte nicht verfügbar',
                'en' => 'Locations not available',
            ],
            'detail' => [
                'de' => 'In diesem Shop können Standorte nicht als Adresse für Versandetiketten genutzt werden.',
                'en' => 'Locations cannot be used as addresses for shipping labels in this shop.',
            ],
        ]));
    }

    public static function emptyOrderLineItemQuantities(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Keine Bestellpositionen ausgewählt',
                'en' => 'No order line items selected',
            ],
            'detail' => [
                'de' => 'Wähle mindestens eine Bestellposition für das Versandetikett aus.',
                'en' => 'Select at least one order item for the shipping label.',
            ],
        ]));
    }

    public static function invalidCustomsIdentificationNumberType(string $type): self
    {
        $supportedTypes = implode(', ', array_map(
            static fn(CustomsIdentificationNumberType $case): string => $case->value,
            CustomsIdentificationNumberType::cases(),
        ));

        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Ungültiger Typ der Zollidentifikationsnummer',
                'en' => 'Invalid customs identification number type',
            ],
            'detail' => [
                'de' => sprintf(
                    'Der Typ "%s" der Zollidentifikationsnummer wird nicht unterstützt. Unterstützte Typen: %s',
                    $type,
                    $supportedTypes,
                ),
                'en' => sprintf(
                    'The customs identification number type "%s" is not supported. Supported types: %s',
                    $type,
                    $supportedTypes,
                ),
            ],
        ]));
    }

    public static function currencyConversionFactorIsZero(
        string $currencyId,
        string $currencyIsoCode,
        Throwable $previous,
    ): self {
        $currencyPage = AdministrationPage::currency($currencyId, $currencyIsoCode);

        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Faktor der Währung ist 0',
                'en' => 'Currency factor is 0',
            ],
            'detail' => [
                'de' => sprintf(
                    'Die Zollwerte lassen sich nicht umrechnen, weil der Faktor der Währung \'%1$s\' 0 ist. Trage den '
                        . 'Wechselkurs unter %2$s im Feld „Faktor“ ein.',
                    $currencyIsoCode,
                    $currencyPage->getLocation()->getGerman(),
                ),
                'en' => sprintf(
                    'The customs values cannot be converted because the factor of the currency \'%1$s\' is 0. Enter '
                        . 'the exchange rate in %2$s in the field "Conversion factor".',
                    $currencyIsoCode,
                    $currencyPage->getLocation()->getEnglish(),
                ),
            ],
            'links' => ShippingErrorLinks::create(administrationPage: $currencyPage),
        ]), $previous);
    }
}
