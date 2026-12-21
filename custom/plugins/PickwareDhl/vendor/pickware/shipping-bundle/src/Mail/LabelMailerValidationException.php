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

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class LabelMailerValidationException extends LabelMailerException
{
    public static function shipmentNotFound(string $shipmentId): self
    {
        return new self(parent::shipmentNotFound($shipmentId)->serializeToJsonApiError());
    }

    public static function shipmentHasNoReturnLabelDocuments(string $shipmentId): self
    {
        return new self(parent::shipmentHasNoReturnLabelDocuments($shipmentId)->serializeToJsonApiError());
    }

    public static function shipmentBelongsToAnOrder(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sendung gehört zu einer Bestellung',
                'en' => 'Shipment belongs to an order',
            ],
            'detail' => [
                'de' => 'Die Sendung gehört zu einer Bestellung. Versende ihre Rücksendeetiketten über die Bestellung.',
                'en' => 'The shipment belongs to an order. Send its return labels via the order.',
            ],
        ]));
    }

    public static function shipmentHasNoSalesChannel(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sendung ohne Verkaufskanal',
                'en' => 'Shipment without sales channel',
            ],
            'detail' => [
                'de' => 'Die Sendung ist keinem Verkaufskanal zugeordnet, über den die E-Mail versendet werden kann. '
                    . 'Lade das Rücksendeetikett herunter und sende es dem Kunden selbst.',
                'en' => 'The shipment is not assigned to a sales channel through which the email can be sent. Download '
                    . 'the return label and send it to the customer yourself.',
            ],
        ]));
    }

    public static function customerAddressHasNoEmail(string $shipmentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'E-Mail-Adresse fehlt',
                'en' => 'Email address missing',
            ],
            'detail' => [
                'de' => 'Die Adresse des Kunden in der Sendung enthält keine E-Mail-Adresse. Lade das '
                    . 'Rücksendeetikett herunter und sende es dem Kunden selbst.',
                'en' => 'The address of the customer in the shipment contains no email address. Download the return '
                    . 'label and send it to the customer yourself.',
            ],
        ]));
    }
}
