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

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The descriptions of the operations every carrier performs, so that all carriers name them alike in every language.
 */
#[Exclude]
class ShipmentsOperationDescription
{
    public static function createLabels(
        ShipmentBlueprint $shipmentBlueprint,
        bool $isReturnShipment,
        ?int $parcelNumber,
    ): TranslatedText {
        return self::describeLabelOperation(
            $shipmentBlueprint,
            $isReturnShipment,
            germanAction: 'erstellen',
            englishAction: 'Create',
            germanDetail: $parcelNumber === null ? null : sprintf('Paket %d', $parcelNumber),
            englishDetail: $parcelNumber === null ? null : sprintf('parcel %d', $parcelNumber),
        );
    }

    public static function cancelLabels(
        ShipmentBlueprint $shipmentBlueprint,
        bool $isReturnShipment,
        ?string $trackingCode,
    ): TranslatedText {
        return self::describeLabelOperation(
            $shipmentBlueprint,
            $isReturnShipment,
            germanAction: 'stornieren',
            englishAction: 'Cancel',
            germanDetail: $trackingCode === null ? null : sprintf('Sendungsnummer %s', $trackingCode),
            englishDetail: $trackingCode === null ? null : sprintf('tracking code %s', $trackingCode),
        );
    }

    public static function createLabelsOfShipments(): TranslatedText
    {
        return new TranslatedText(german: 'Versandetiketten erstellen', english: 'Create labels');
    }

    public static function cancelLabelsOfShipments(): TranslatedText
    {
        return new TranslatedText(german: 'Versandetiketten stornieren', english: 'Cancel labels');
    }

    private static function describeLabelOperation(
        ShipmentBlueprint $shipmentBlueprint,
        bool $isReturnShipment,
        string $germanAction,
        string $englishAction,
        ?string $germanDetail,
        ?string $englishDetail,
    ): TranslatedText {
        $customerAddress = $isReturnShipment ? $shipmentBlueprint->getSenderAddress() : $shipmentBlueprint->getReceiverAddress();
        $customerName = $customerAddress->getFullName() ?: $customerAddress->getCompany();
        $isSingleLabel = $germanDetail !== null;
        $germanLabels = ($isReturnShipment ? 'Retourenetikett' : 'Versandetikett') . ($isSingleLabel ? '' : 'en');
        $englishLabels = ($isReturnShipment ? 'return label' : 'label') . ($isSingleLabel ? '' : 's');

        return new TranslatedText(
            german: sprintf('%s für %s %s', $germanLabels, $customerName, $germanAction)
                . ($isSingleLabel ? ', ' . $germanDetail : ''),
            english: sprintf('%s %s for %s', $englishAction, $englishLabels, $customerName)
                . ($isSingleLabel ? ', ' . $englishDetail : ''),
        );
    }
}
