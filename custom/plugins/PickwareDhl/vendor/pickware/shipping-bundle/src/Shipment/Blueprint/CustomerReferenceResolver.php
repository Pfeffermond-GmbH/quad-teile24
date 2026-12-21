<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Blueprint;

use Pickware\ShippingBundle\Parcel\ParcelItem;
use Pickware\ShippingBundle\Shipment\CustomerReferenceConfiguration;
use Pickware\ShippingBundle\Shipment\CustomerReferenceSource;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;

class CustomerReferenceResolver
{
    private const PRODUCT_NUMBER_SEPARATOR = ', ';
    private const TRUNCATION_INDICATOR = '...';

    /**
     * @param array<string, mixed>|null $orderCustomFields
     */
    public function assignCustomerReferences(
        ShipmentBlueprint $shipmentBlueprint,
        CustomerReferenceConfiguration $configuration,
        ?string $orderNumber,
        ?array $orderCustomFields,
        ?int $maxLength = null,
    ): void {
        switch ($configuration->getSource()) {
            case CustomerReferenceSource::OrderNumber:
                $this->assignSharedReference($shipmentBlueprint, $orderNumber, $maxLength);
                break;
            case CustomerReferenceSource::OrderCustomField:
                $this->assignSharedReference(
                    $shipmentBlueprint,
                    $this->resolveOrderCustomFieldValue($configuration, $orderCustomFields),
                    $maxLength,
                );
                break;
            case CustomerReferenceSource::ProductNumbers:
                $this->assignProductNumberReferences($shipmentBlueprint, $maxLength);
                break;
        }
    }

    private function assignSharedReference(
        ShipmentBlueprint $shipmentBlueprint,
        ?string $reference,
        ?int $maxLength,
    ): void {
        $shipmentBlueprint->setCustomerReference($this->truncate($reference, $maxLength));

        $parcels = $shipmentBlueprint->getParcels();
        foreach ($parcels as $index => $parcel) {
            $parcel->setCustomerReference($this->truncate(
                $reference,
                $maxLength,
                count($parcels) > 1 ? sprintf('-%d', $index + 1) : '',
            ));
        }
    }

    private function assignProductNumberReferences(ShipmentBlueprint $shipmentBlueprint, ?int $maxLength): void
    {
        $allParcelItems = [];
        foreach ($shipmentBlueprint->getParcels() as $parcel) {
            $parcel->setCustomerReference($this->formatProductNumbers($parcel->getItems(), $maxLength));
            $allParcelItems = array_merge($allParcelItems, $parcel->getItems());
        }

        $shipmentBlueprint->setCustomerReference($this->formatProductNumbers($allParcelItems, $maxLength));
    }

    /**
     * @param array<string, mixed>|null $orderCustomFields
     */
    private function resolveOrderCustomFieldValue(
        CustomerReferenceConfiguration $configuration,
        ?array $orderCustomFields,
    ): ?string {
        if ($configuration->getOrderCustomFieldName() === null) {
            return null;
        }

        $value = $orderCustomFields[$configuration->getOrderCustomFieldName()] ?? null;
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<ParcelItem> $parcelItems
     */
    private function formatProductNumbers(array $parcelItems, ?int $maxLength): ?string
    {
        $quantitiesByProductNumber = [];
        foreach ($parcelItems as $parcelItem) {
            $productNumber = $parcelItem->getProductNumber();
            if ($productNumber === null || $productNumber === '') {
                continue;
            }
            $quantitiesByProductNumber[$productNumber] = ($quantitiesByProductNumber[$productNumber] ?? 0) + $parcelItem->getQuantity();
        }
        ksort($quantitiesByProductNumber);

        $productNumbers = [];
        foreach ($quantitiesByProductNumber as $productNumber => $quantity) {
            $productNumbers[] = $quantity > 1 ? sprintf('%dx %s', $quantity, $productNumber) : (string) $productNumber;
        }

        if ($productNumbers === []) {
            return null;
        }

        $reference = implode(self::PRODUCT_NUMBER_SEPARATOR, $productNumbers);
        if ($maxLength === null || mb_strlen($reference) <= $maxLength) {
            return $reference;
        }

        return $this->truncateProductNumbers($productNumbers, $maxLength);
    }

    /**
     * Cuts on the separator so that no half product number ends up on the label.
     *
     * @param list<string> $productNumbers
     */
    private function truncateProductNumbers(array $productNumbers, int $maxLength): string
    {
        $indicator = self::PRODUCT_NUMBER_SEPARATOR . self::TRUNCATION_INDICATOR;
        $maxLengthWithoutIndicator = $maxLength - mb_strlen($indicator);

        $includedProductNumbers = [];
        $includedLength = 0;
        foreach ($productNumbers as $productNumber) {
            $separatorLength = $includedProductNumbers === [] ? 0 : mb_strlen(self::PRODUCT_NUMBER_SEPARATOR);
            if ($includedLength + $separatorLength + mb_strlen($productNumber) > $maxLengthWithoutIndicator) {
                break;
            }
            $includedProductNumbers[] = $productNumber;
            $includedLength += $separatorLength + mb_strlen($productNumber);
        }

        if ($includedProductNumbers === []) {
            return mb_substr(implode(self::PRODUCT_NUMBER_SEPARATOR, $productNumbers), 0, $maxLength);
        }

        return implode(self::PRODUCT_NUMBER_SEPARATOR, $includedProductNumbers) . $indicator;
    }

    /**
     * The suffix is reserved before cutting, so a parcel index survives truncation instead of being cut off, which
     * would leave all parcels of a shipment with the same reference.
     */
    private function truncate(?string $reference, ?int $maxLength, string $suffix = ''): ?string
    {
        if ($reference === null) {
            return null;
        }
        if ($maxLength === null) {
            return $reference . $suffix;
        }

        return mb_substr($reference, 0, max($maxLength - mb_strlen($suffix), 0)) . $suffix;
    }
}
