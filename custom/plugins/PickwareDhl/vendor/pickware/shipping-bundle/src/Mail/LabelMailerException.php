<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Mail;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;

class LabelMailerException extends Exception implements JsonApiErrorSerializable
{
    private const ERROR_CODE_NAMESPACE = 'PICKWARE_SHIPPING__LABEL_MAILER__';
    public const FAILED_TO_RENDER_MAIL_TEMPLATE = self::ERROR_CODE_NAMESPACE . 'FAILED_TO_RENDER_MAIL_TEMPLATE';
    public const NO_MAIL_TEMPLATE_CONFIGURED_FOR_CARRIER = self::ERROR_CODE_NAMESPACE . 'NO_MAIL_TEMPLATE_CONFIGURED_FOR_CARRIER';
    public const ORDER_DELIVERY_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'ORDER_DELIVERY_NOT_FOUND';
    public const SHIPMENT_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'SHIPMENT_NOT_FOUND';
    public const SHIPMENT_HAS_NO_RETURN_LABEL_DOCUMENTS = self::ERROR_CODE_NAMESPACE . 'SHIPMENT_HAS_NO_RETURN_LABEL_DOCUMENTS';

    private JsonApiError $jsonApiError;

    public function __construct(JsonApiError $jsonApiError)
    {
        $this->jsonApiError = $jsonApiError;
        parent::__construct($jsonApiError->getDetail());
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function noMailTemplateConfiguredForCarrier(string $carrierName): self
    {
        $mailTemplatesPage = AdministrationPage::mailTemplates();

        return new self(new LocalizableJsonApiError([
            'code' => self::NO_MAIL_TEMPLATE_CONFIGURED_FOR_CARRIER,
            'title' => [
                'de' => 'E-Mail-Template fehlt',
                'en' => 'Email template missing',
            ],
            'detail' => [
                'de' => sprintf(
                    'Es gibt kein E-Mail-Template für Rücksendeetiketten von %s. Lege es unter %s an.',
                    $carrierName,
                    $mailTemplatesPage->getLocation()->getGerman(),
                ),
                'en' => sprintf(
                    'There is no email template for return labels of %s. Add it in %s.',
                    $carrierName,
                    $mailTemplatesPage->getLocation()->getEnglish(),
                ),
            ],
            'meta' => [
                'carrierName' => $carrierName,
            ],
            'links' => ShippingErrorLinks::create(administrationPage: $mailTemplatesPage),
        ]));
    }

    public static function failedToRenderMailTemplate(string $mailTemplateTypeName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::FAILED_TO_RENDER_MAIL_TEMPLATE,
            'title' => [
                'de' => 'E-Mail konnte nicht versendet werden',
                'en' => 'Email could not be sent',
            ],
            'detail' => [
                'de' => sprintf(
                    'Die E-Mail mit dem Template „%s“ konnte nicht erstellt oder versendet werden. Prüfe das '
                        . 'Template unter Einstellungen > E-Mail-Templates und die Fehlermeldung unter '
                        . 'Einstellungen > System > Ereignis-Logs.',
                    $mailTemplateTypeName,
                ),
                'en' => sprintf(
                    'The email with the template "%s" could not be created or sent. Check the template in Settings > '
                        . 'Email templates and the error message in Settings > System > Event logs.',
                    $mailTemplateTypeName,
                ),
            ],
            'meta' => [
                'mailTemplateTypeName' => $mailTemplateTypeName,
            ],
        ]));
    }

    public static function orderDeliveryNotFound(string $orderDeliveryId): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ORDER_DELIVERY_NOT_FOUND,
            'title' => [
                'de' => 'Lieferung nicht gefunden',
                'en' => 'Order delivery not found',
            ],
            'detail' => [
                'de' => 'Die Lieferung der Bestellung wurde nicht gefunden. Lade die Seite neu.',
                'en' => 'The delivery of the order was not found. Reload the page.',
            ],
            'meta' => [
                'orderDeliveryId' => $orderDeliveryId,
            ],
        ]));
    }

    public static function shipmentNotFound(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::SHIPMENT_NOT_FOUND,
            'title' => [
                'de' => 'Sendung nicht gefunden',
                'en' => 'Shipment not found',
            ],
            'detail' => [
                'de' => 'Die Sendung wurde nicht gefunden. Lade die Seite neu.',
                'en' => 'The shipment was not found. Reload the page.',
            ],
            'meta' => [
                'shipmentId' => $shipmentId,
            ],
        ]));
    }

    public static function shipmentHasNoReturnLabelDocuments(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::SHIPMENT_HAS_NO_RETURN_LABEL_DOCUMENTS,
            'title' => [
                'de' => 'Sendung hat keine Rücksendeetiketten',
                'en' => 'Shipment has no return labels',
            ],
            'detail' => [
                'de' => 'Zu dieser Sendung gibt es keine Rücksendeetiketten.',
                'en' => 'This shipment has no return labels.',
            ],
            'meta' => [
                'shipmentId' => $shipmentId,
            ],
        ]));
    }
}
