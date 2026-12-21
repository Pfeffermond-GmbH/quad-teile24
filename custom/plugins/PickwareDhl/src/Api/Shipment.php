<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonSerializable;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\PickwareDhl\Adapter\DhlAdapterException;
use Pickware\PickwareDhl\Api\Services\AbstractShipmentOrderOption;
use Pickware\ShippingBundle\Parcel\Parcel;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\Country;
use Pickware\ShippingBundle\Shipment\ShipmentType;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class Shipment implements JsonSerializable
{
    public const SHIP_DATE_TIMEZONE = 'Europe/Berlin';
    private const WARENPOST_INTERNATIONAL_MAX_CUSTOMS_VALUE_IN_EUR = 1000;

    /** @var string Fallback post number which is used for a beta function where no post number is required */
    private const FALLBACK_POST_NUMBER = '1111111';

    private bool $exportDocumentCreationEnabled = false;
    private ?Incoterm $termsOfTrade;

    /** @var array<string, mixed> */
    private array $exportInformation;

    private ?string $customsDocumentBatchId = null;
    private string $billingNumber;

    /** @var array<string, mixed> */
    private array $shipper;

    /** @var array<string, mixed> */
    private array $consignee;

    /**
     * @param AbstractShipmentOrderOption[] $shipmentServices
     * @param array<int, string> $permitNumbers
     * @param array<int, string> $certificateNumbers
     */
    public function __construct(
        private readonly Address $receiverAddress,
        private readonly Address $senderAddress,
        private readonly Parcel $parcel,
        private readonly DhlProduct $product,
        private readonly array $shipmentServices,
        private readonly MoneyValue $totalFees,
        private readonly array $permitNumbers,
        private readonly array $certificateNumbers,
        private readonly DhlBillingInformation $dhlBillingInformation,
        private readonly DateTimeImmutable $shipmentDate,
        private readonly bool $betaFeaturesEnabled,
        private readonly ?ShipmentType $typeOfShipment = null,
        private readonly ?string $explanationIfTypeOfShipmentIsOther = null,
        private readonly ?string $invoiceNumber = null,
        private readonly ?string $movementReferenceNumber = null,
    ) {
        $parcelWeight = $this->parcel->getTotalWeight();
        if ($parcelWeight === null) {
            throw DhlAdapterException::parcelTotalWeightIsUndefined();
        }

        self::validateAddress('sender', $this->senderAddress);
        self::validateAddress('receiver', $this->receiverAddress);

        // Resolved here, not when the request is serialized, so that a problem fails this shipment and not every
        // shipment sent in the same request.
        $this->billingNumber = $this->dhlBillingInformation->getBillingNumberForProduct($this->product);
        $this->shipper = self::getAddressAsShipperAddressArray($this->senderAddress);
        $this->consignee = self::getAddressAsReceiverAddressArray($this->receiverAddress, $this->betaFeaturesEnabled);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $shipment = [
            'product' => $this->product->getCode(),
            'billingNumber' => $this->billingNumber,
            'creationSoftware' => 'Pickware DHL',
            'shipDate' => $this->shipmentDate->setTimezone(new DateTimeZone(self::SHIP_DATE_TIMEZONE))->format('Y-m-d'),
            'shipper' => $this->shipper,
            'consignee' => $this->consignee,
            'details' => [
                'dim' => [
                    'uom' => 'mm',
                    'height' => ceil($this->parcel->getDimensions()?->getHeight()->convertTo('mm') ?? 0.0),
                    'length' => ceil($this->parcel->getDimensions()?->getLength()->convertTo('mm') ?? 0.0),
                    'width' => ceil($this->parcel->getDimensions()?->getWidth()->convertTo('mm') ?? 0.0),
                ],
                'weight' => [
                    'uom' => 'kg',
                    'value' => round($this->parcel->getTotalWeight()->convertTo('kg'), precision: 3),
                ],
            ],
        ];

        if ($this->parcel->getCustomerReference() !== null) {
            // DHL requires the reference to be at least 8 characters. Since the reference
            // usually is the order number, it can easily be less than 8 characters. The
            // reference is then padded with #s.
            $shipment['refNo'] = str_pad($this->parcel->getCustomerReference(), 8, ' ', STR_PAD_RIGHT);
        }

        if ($this->exportDocumentCreationEnabled) {
            $shipment['customs'] = $this->exportInformation;
        }

        foreach ($this->shipmentServices as $shipmentService) {
            $shipmentService->applyToShipmentArray($shipment);
        }

        if ($this->customsDocumentBatchId !== null) {
            // DHL takes the commercial invoice of a shipment to the USA as part of the customs data, any other one as paperless customs.
            if (mb_strtoupper($this->receiverAddress->getCountryIso()) === 'US') {
                $shipment['customs']['invoiceUsCustoms'] = $this->customsDocumentBatchId;
            } else {
                $shipment['services']['paperlessCustoms'] = $this->customsDocumentBatchId;
            }
        }

        return $shipment;
    }

    private static function validateAddress(string $addressOwner, Address $address): void
    {
        if (self::isShipperRefAddress($address)) {
            return;
        }

        if (count($address->getOptimizedNameArray()) === 0) {
            throw DhlAdapterException::missingAddressProperty($addressOwner, 'name, company or address addition');
        }
        if ($address->getCountryIso() === '') {
            throw DhlAdapterException::missingAddressProperty($addressOwner, 'country');
        }
    }

    public function getParcel(): Parcel
    {
        return $this->parcel;
    }

    /**
     * @return AbstractShipmentOrderOption[]
     */
    public function getShipmentServices(): array
    {
        return $this->shipmentServices;
    }

    public function enableExportDocumentCreation(?Incoterm $termsOfTrade): void
    {
        $this->exportDocumentCreationEnabled = true;
        $this->termsOfTrade = $termsOfTrade;

        if (!$this->typeOfShipment) {
            throw DhlAdapterException::typeOfShipmentMissing();
        }

        if (
            $this->product->getCode() === DhlProduct::CODE_DHL_WARENPOST_INTERNATIONAL
            && $this->parcel->getTotalValue() !== null
            && $this->parcel->getTotalValue()->getValue() > self::WARENPOST_INTERNATIONAL_MAX_CUSTOMS_VALUE_IN_EUR
        ) {
            throw DhlAdapterException::orderRequiresExportDeclaration(self::WARENPOST_INTERNATIONAL_MAX_CUSTOMS_VALUE_IN_EUR);
        }

        $this->exportInformation = $this->generateExportPayload();
    }

    public function attachCustomsDocuments(string $customsDocumentBatchId): void
    {
        $this->customsDocumentBatchId = $customsDocumentBatchId;
    }

    public function isExportDocumentCreationEnabled(): bool
    {
        return $this->exportDocumentCreationEnabled;
    }

    public function getTermsOfTrade(): ?Incoterm
    {
        return $this->termsOfTrade;
    }

    public function getShipmentDate(): DateTimeImmutable
    {
        return $this->shipmentDate;
    }

    /**
     * @return array<string, mixed>
     */
    private static function getAddressAsShipperAddressArray(Address $address): array
    {
        if (self::isShipperRefAddress($address)) {
            return [
                'shipperRef' => $address->getHouseNumber(),
            ];
        }

        $names = $address->getOptimizedNameArray(['name1', 'name2', 'name3'], prioritizeCompanyIfSet: true);

        $contactName = sprintf('%s %s', $address->getFirstName(), $address->getLastName());

        $addressArray = array_merge($names, [
            'addressStreet' => $address->getStreet(),
            'city' => $address->getCity(),
            'country' => self::getIso3CountryCode($address),
        ]);

        if ($address->getHouseNumber() !== '') {
            $addressArray['addressHouse'] = $address->getHouseNumber();
        }

        if ($address->getZipCode() !== '') {
            $addressArray['postalCode'] = $address->getZipCode();
        }

        if (trim($contactName)) {
            $addressArray['contactName'] = $contactName;
        }

        if ($address->getEmail()) {
            $addressArray['email'] = $address->getEmail();
        }

        return $addressArray;
    }

    /**
     * @return array<string, mixed>
     */
    private static function getAddressAsReceiverAddressArray(Address $address, bool $betaFeaturesEnabled): array
    {
        $contactName = trim(sprintf('%s %s', $address->getFirstName(), $address->getLastName()));

        if (DhlPickupLocation::isPostOffice($address)) {
            if (mb_strlen(ltrim($address->getHouseNumber(), '0')) > 3) {
                throw DhlAdapterException::postOfficeNumberInvalid($address->getHouseNumber());
            }
            $postNumber = DhlPostNumber::fromAddressAddition($address->getAddressAddition());
            if ($postNumber !== null || $address->getEmail() !== '') {
                return array_filter([
                    'name' => $contactName,
                    'retailID' => (int) $address->getHouseNumber(),
                    'postNumber' => $postNumber,
                    'email' => $address->getEmail(),
                    'city' => $address->getCity(),
                    'country' => self::getIso3CountryCode($address),
                    'postalCode' => $address->getZipCode(),
                ], fn(int|string|null $value) => $value !== null && $value !== '');
            }
        }

        if (DhlPickupLocation::isPackstation($address)) {
            // DHL rejects the whole request, every other shipment in it included, when the number is not an integer.
            if (preg_match('/^0*[0-9]{3}$/', $address->getHouseNumber()) !== 1) {
                throw DhlAdapterException::packstationNumberInvalid($address->getHouseNumber());
            }
            // DHL rejects an unrecognized post number, so the shop operator sees the error and can correct it.
            $postNumber = DhlPostNumber::fromAddressAddition($address->getAddressAddition()) ?? $address->getAddressAddition();
            if ($postNumber === '' && $betaFeaturesEnabled) {
                $postNumber = self::FALLBACK_POST_NUMBER;
            }

            return array_filter([
                'name' => $contactName !== '' ? $contactName : $address->getCompany(),
                'lockerID' => (int) $address->getHouseNumber(),
                'postNumber' => $postNumber,
                'city' => $address->getCity(),
                'country' => self::getIso3CountryCode($address),
                'postalCode' => $address->getZipCode(),
                'email' => $address->getEmail(),
            ], fn(int|string $value) => $value !== '');
        }

        $addressArray = array_merge($address->getOptimizedNameArray(['name1', 'name2', 'name3'], prioritizeCompanyIfSet: true), [
            'addressStreet' => $address->getStreet(),
            'city' => $address->getCity(),
            'country' => self::getIso3CountryCode($address),
        ]);

        // DHL rejects an empty house number but accepts a missing one for addresses abroad.
        if ($address->getHouseNumber() !== '') {
            $addressArray['addressHouse'] = $address->getHouseNumber();
        }

        if ($address->getZipCode() !== '') {
            $addressArray['postalCode'] = $address->getZipCode();
        }

        if ($address->getStateIso()) {
            $addressArray['state'] = $address->getStateIso();
        }

        if ($contactName !== '') {
            $addressArray['contactName'] = $contactName;
        }

        if ($address->getEmail()) {
            $addressArray['email'] = $address->getEmail();
        }

        if ($address->getPhone()) {
            $addressArray['phone'] = $address->getPhone();
        }

        return $addressArray;
    }

    private static function getIso3CountryCode(Address $address): string
    {
        try {
            return mb_strtoupper((new Country($address->getCountryIso()))->getIso3Code());
        } catch (InvalidArgumentException) {
            throw DhlAdapterException::countryNotSupported($address->getCountryIso());
        }
    }

    private function getCustomsReference(Address $address): string
    {
        return $address->getCustomsIdentificationNumberForReceiver($this->receiverAddress)?->getTrimmedNumber() ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    private function generateExportPayload(): array
    {
        // Create export document
        $exportDocument = [
            'invoiceNo' => $this->invoiceNumber,
            'exportType' => $this->getExportTypeByShipmentType($this->typeOfShipment),
            'exportDescription' => $this->explanationIfTypeOfShipmentIsOther,
            'permitNo' => implode(',', $this->permitNumbers),
            'attestationNo' => implode(',', $this->certificateNumbers),
            'shipperCustomsRef' => $this->getCustomsReference($this->senderAddress),
            'consigneeCustomsRef' => $this->getCustomsReference($this->receiverAddress),
            'items' => [],
        ];

        if ($this->termsOfTrade !== null) {
            $exportDocument['shippingConditions'] = $this->termsOfTrade;
        }

        if ($this->movementReferenceNumber) {
            $exportDocument['MRN'] = $this->movementReferenceNumber;
            $exportDocument['hasElectronicExportNotification'] = true;
        }

        foreach ($this->parcel->getItems() as $item) {
            $customsValue = $item->getUnitPrice();
            if ($customsValue === null) {
                throw DhlAdapterException::missingCustomsValueForParcelItem($item);
            }

            if ($item->getUnitWeight() === null) {
                throw DhlAdapterException::missingWeightForParcelItem($item);
            }

            if ($item->getCountryOfOrigin() === null) {
                throw DhlAdapterException::missingCountryOfOriginForParcelItem($item);
            }

            $exportDocument['items'][] = [
                'itemDescription' => $item->getCustomsDescription(),
                'countryOfOrigin' => mb_strtoupper($item->getCountryOfOrigin()->getIso3Code()),
                'hsCode' => $item->getTariffNumber(),
                'packagedQuantity' => $item->getQuantity(),
                'itemValue' => [
                    'currency' => $customsValue->getCurrency()->getIsoCode(),
                    'value' => round($customsValue->getValue(), 2),
                ],
                'itemWeight' => [
                    'uom' => 'kg',
                    // When rounding the weights of individual items in a parcel, it's possible for the total weight of the
                    // parcel to be less than the sum of each item's weight. For example, if one item weighs 4.5g and
                    // another weighs 9.5g, the sum is 14g. However, if the weights are rounded before adding them together,
                    // the sum would be 15g. DHL requires that the sum of the items' weights be less than or equal to the
                    // total weight of the parcel, or else the label creation process will fail. To avoid this issue, we use
                    // the floor() function to round down the weights of the individual items instead of rounding them.
                    // Unfortunately, floor() does not accept a $precision parameter, so we need to convert the weights to
                    // grams, round them down to the nearest gram, and then convert them back to kilograms.
                    'value' => floor($item->getUnitWeight()->convertTo('g')) / 1000,
                ],
            ];
        }

        if ($this->parcel->getTotalValue() === null) {
            throw DhlAdapterException::customsInformationMissingTotalValue();
        }

        // Postal charges is a required field for export documents but the value of the fees can be Zero.
        // If no Fees are currently set then the currency of the Fees is XXX but DHL uses the currency of the
        // postal charges for all money values on the export document. Because of this we are using the currency
        // of the total parcel value for the postal charges.
        $exportDocument['postalCharges'] = [
            'currency' => $this->parcel->getTotalValue()->getCurrency()->getIsoCode(),
            'value' => $this->totalFees->getValue(),
        ];

        return $exportDocument;
    }

    public function getReceiverAddress(): Address
    {
        return $this->receiverAddress;
    }

    public function getSenderAddress(): Address
    {
        return $this->senderAddress;
    }

    public function getProduct(): DhlProduct
    {
        return $this->product;
    }

    public function getBillingInformation(): DhlBillingInformation
    {
        return $this->dhlBillingInformation;
    }

    private function getExportTypeByShipmentType(ShipmentType $type): string
    {
        return match ($type) {
            ShipmentType::CommercialSample => 'COMMERCIAL_SAMPLE',
            ShipmentType::Documents => 'DOCUMENT',
            ShipmentType::Gift => 'PRESENT',
            ShipmentType::Other => 'OTHER',
            ShipmentType::ReturnedGoods => 'RETURN_OF_GOODS',
            ShipmentType::SaleOfGoods => 'COMMERCIAL_GOODS',
        };
    }

    private static function isShipperRefAddress(Address $address): bool
    {
        return $address->getStreet() === 'ShipperRef';
    }
}
