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

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Pickware\PickwareDhl\Api\DhlLabelRequestOptions;
use Pickware\PickwareDhl\Api\DhlPrintFormat;
use Pickware\PickwareDhl\Api\DhlProduct;
use Pickware\PickwareDhl\Api\DhlReturnLabelType;
use Pickware\PickwareDhl\Api\Incoterm;
use Pickware\PickwareDhl\Api\Services\AbstractShipmentOrderOption;
use Pickware\PickwareDhl\Api\Services\AdditionalInsuranceServiceOption;
use Pickware\PickwareDhl\Api\Services\BulkyGoodsServiceOption;
use Pickware\PickwareDhl\Api\Services\CashOnDeliveryServiceOption;
use Pickware\PickwareDhl\Api\Services\ClosestDroppointDeliveryServiceOption;
use Pickware\PickwareDhl\Api\Services\CostCenterOption;
use Pickware\PickwareDhl\Api\Services\EconomyServiceOption;
use Pickware\PickwareDhl\Api\Services\EnclosedReturnLabelOption;
use Pickware\PickwareDhl\Api\Services\EndorsementServiceOption;
use Pickware\PickwareDhl\Api\Services\EndorsementType;
use Pickware\PickwareDhl\Api\Services\GoGreenPlusServiceOption;
use Pickware\PickwareDhl\Api\Services\IdentCheckServiceOption;
use Pickware\PickwareDhl\Api\Services\MinimumAge;
use Pickware\PickwareDhl\Api\Services\NamedPersonOnlyServiceOption;
use Pickware\PickwareDhl\Api\Services\NoNeighbourDeliveryServiceOption;
use Pickware\PickwareDhl\Api\Services\ParcelOutletRoutingServiceOption;
use Pickware\PickwareDhl\Api\Services\PostalDeliveryDutyPaidServiceOption;
use Pickware\PickwareDhl\Api\Services\PreferredDayServiceOption;
use Pickware\PickwareDhl\Api\Services\PreferredLocationServiceOption;
use Pickware\PickwareDhl\Api\Services\PreferredNeighbourServiceOption;
use Pickware\PickwareDhl\Api\Services\PremiumServiceOption;
use Pickware\PickwareDhl\Api\Services\SignedForByRecipientServiceOption;
use Pickware\PickwareDhl\Api\Services\VisualCheckOfAgeServiceOption;
use Pickware\PickwareDhl\Api\Shipment;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\ShipmentType;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlShipmentConfig
{
    /**
     * @param array<string, mixed> $shipmentConfig
     */
    public function __construct(private readonly array $shipmentConfig) {}

    /**
     * @return list<AbstractShipmentOrderOption>
     */
    public function getShipmentOrderOptions(DhlConfig $dhlConfig, Address $receiverAddress): array
    {
        $shipmentOrderOptions = [];
        if (isset($this->shipmentConfig['bulkyGoods']) && $this->shipmentConfig['bulkyGoods']) {
            $shipmentOrderOptions[] = new BulkyGoodsServiceOption();
        }
        if (isset($this->shipmentConfig['enclosedReturnLabel']) && $this->shipmentConfig['enclosedReturnLabel']) {
            $shipmentOrderOptions[] = new EnclosedReturnLabelOption($dhlConfig->getBillingInformation());
        }
        if (isset($this->shipmentConfig['namedPersonOnly']) && $this->shipmentConfig['namedPersonOnly']) {
            $shipmentOrderOptions[] = new NamedPersonOnlyServiceOption();
        }
        if (
            isset($this->shipmentConfig['visualCheckOfAge'])
            && MinimumAge::tryFrom((int) ($this->shipmentConfig['visualCheckOfAge']))
        ) {
            $shipmentOrderOptions[] = new VisualCheckOfAgeServiceOption(
                MinimumAge::from((int) ($this->shipmentConfig['visualCheckOfAge'])),
            );
        }
        if (
            isset($this->shipmentConfig['additionalInsurance'])
            && is_numeric($this->shipmentConfig['additionalInsurance'])
            && (float) ($this->shipmentConfig['additionalInsurance']) > 0
        ) {
            $shipmentOrderOptions[] = new AdditionalInsuranceServiceOption(
                (float) ($this->shipmentConfig['additionalInsurance']),
            );
        }
        if (isset($this->shipmentConfig['codEnabled']) && $this->shipmentConfig['codEnabled']) {
            if (!isset($this->shipmentConfig['codAmount'])) {
                throw DhlAdapterException::cashOnDeliveryAmountMissing();
            }

            $shipmentOrderOptions[] = new CashOnDeliveryServiceOption(
                $dhlConfig->getBankTransferData(),
                (float) $this->shipmentConfig['codAmount'],
            );
        }
        if (isset($this->shipmentConfig['identCheckEnabled']) && $this->shipmentConfig['identCheckEnabled']) {
            $dateOfBirth = null;
            if (!empty($this->shipmentConfig['identCheckDateOfBirth'])) {
                // | will reset all not required information to 0 which makes testing the date of birth easier
                // Further documentation: https://www.php.net/manual/en/datetimeimmutable.createfromformat.php
                $dateOfBirth = DateTime::createFromFormat('Y-m-d|', $this->shipmentConfig['identCheckDateOfBirth']);
                if (!$dateOfBirth) {
                    throw DhlAdapterException::shipmentConfigIsMissingDateOfBirthOrInWrongFormat();
                }
            }

            $givenName = trim((string) ($this->shipmentConfig['identCheckGivenName'] ?? ''));
            $surname = trim((string) ($this->shipmentConfig['identCheckSurname'] ?? ''));
            $minimumAge = MinimumAge::tryFrom((int) ($this->shipmentConfig['identCheckMinimumAge'] ?? 0));
            if ($givenName === '' || $surname === '' || ($minimumAge === null && $dateOfBirth === null)) {
                throw DhlAdapterException::identCheckIncomplete();
            }

            $shipmentOrderOptions[] = new IdentCheckServiceOption($givenName, $surname, $dateOfBirth, $minimumAge);
        }
        if (isset($this->shipmentConfig['preferredDay']) && $this->shipmentConfig['preferredDay'] !== '') {
            // | will reset all not required information to 0 which makes testing the preferred day easier
            // Further documentation: https://www.php.net/manual/en/datetimeimmutable.createfromformat.php
            $preferredDay = DateTimeImmutable::createFromFormat('Y-m-d|', $this->shipmentConfig['preferredDay']);
            if (!$preferredDay) {
                throw DhlAdapterException::shipmentConfigHasPreferredDayInWrongFormat();
            }
            $shipmentOrderOptions[] = new PreferredDayServiceOption($preferredDay);
        }
        if (isset($this->shipmentConfig['preferredNeighbour']) && $this->shipmentConfig['preferredNeighbour'] !== '') {
            $shipmentOrderOptions[] = new PreferredNeighbourServiceOption($this->shipmentConfig['preferredNeighbour']);
        }
        if (isset($this->shipmentConfig['preferredLocation']) && $this->shipmentConfig['preferredLocation'] !== '') {
            $shipmentOrderOptions[] = new PreferredLocationServiceOption($this->shipmentConfig['preferredLocation']);
        }
        if (isset($this->shipmentConfig['noNeighbourDelivery']) && $this->shipmentConfig['noNeighbourDelivery']) {
            $shipmentOrderOptions[] = new NoNeighbourDeliveryServiceOption();
        }
        $endorsementType = EndorsementType::tryFromConfig((string) ($this->shipmentConfig['endorsement'] ?? ''));
        if ($endorsementType !== null) {
            $shipmentOrderOptions[] = new EndorsementServiceOption($endorsementType);
        }
        if (isset($this->shipmentConfig['parcelOutletRouting']) && $this->shipmentConfig['parcelOutletRouting']) {
            $shipmentOrderOptions[] = new ParcelOutletRoutingServiceOption($receiverAddress->getEmail());
        }
        $product = $this->shipmentConfig['product'] ?? '';
        if (
            $product === DhlProduct::CODE_DHL_WARENPOST_INTERNATIONAL
            && isset($this->shipmentConfig['premium'])
            && $this->shipmentConfig['premium']
        ) {
            $shipmentOrderOptions[] = new PremiumServiceOption();
        }
        if ($product === DhlProduct::CODE_DHL_PAKET_INTERNATIONAL) {
            $internationalDeliveryTypeOption = match ($this->shipmentConfig['internationalDeliveryType'] ?? '') {
                'economy' => new EconomyServiceOption(),
                'premium' => new PremiumServiceOption(),
                'closestDropPoint' => new ClosestDroppointDeliveryServiceOption(),
                default => null,
            };
            if ($internationalDeliveryTypeOption !== null) {
                $shipmentOrderOptions[] = $internationalDeliveryTypeOption;
            }
        }
        if (isset($this->shipmentConfig['postalDeliveryDutyPaid']) && $this->shipmentConfig['postalDeliveryDutyPaid']) {
            $shipmentOrderOptions[] = new PostalDeliveryDutyPaidServiceOption();
        }
        if (isset($this->shipmentConfig['signedForByRecipient']) && $this->shipmentConfig['signedForByRecipient']) {
            $shipmentOrderOptions[] = new SignedForByRecipientServiceOption();
        }
        if (isset($this->shipmentConfig['goGreenPlus']) && $this->shipmentConfig['goGreenPlus']) {
            $shipmentOrderOptions[] = new GoGreenPlusServiceOption();
        }
        if (isset($this->shipmentConfig['costCenter']) && trim($this->shipmentConfig['costCenter']) !== '') {
            $shipmentOrderOptions[] = new CostCenterOption(trim($this->shipmentConfig['costCenter']));
        }

        return $shipmentOrderOptions;
    }

    /**
     * @return list<AbstractShipmentOrderOption>
     */
    public function getReturnShipmentOrderOptions(): array
    {
        $shipmentOrderOptions = [];
        if (isset($this->shipmentConfig['goGreenPlus']) && $this->shipmentConfig['goGreenPlus']) {
            $shipmentOrderOptions[] = new GoGreenPlusServiceOption();
        }

        return $shipmentOrderOptions;
    }

    // DHL rejects a ship date in the past, which a label created later for a stored blueprint would otherwise send.
    public function getShipDate(DateTimeImmutable $now): DateTimeImmutable
    {
        $configuredShipDate = $this->shipmentConfig['shipDate'] ?? '';
        $timezone = new DateTimeZone(Shipment::SHIP_DATE_TIMEZONE);
        if ($configuredShipDate === '' || $configuredShipDate <= $now->setTimezone($timezone)->format('Y-m-d')) {
            return $now;
        }

        $shipDate = DateTimeImmutable::createFromFormat('Y-m-d|', $configuredShipDate, $timezone);
        if (!$shipDate) {
            throw new LogicException(sprintf('The ship date \'%s\' in the shipment config is not formatted as Y-m-d.', $configuredShipDate));
        }

        return $shipDate;
    }

    public function getReturnLabelType(): DhlReturnLabelType
    {
        return DhlReturnLabelType::tryFrom($this->shipmentConfig['returnLabelType'] ?? '') ?? DhlReturnLabelType::ShipmentLabel;
    }

    public function getProduct(): DhlProduct
    {
        $productCode = $this->shipmentConfig['product'] ?? '';

        if ($productCode === 'V55PAK') {
            throw DhlAdapterException::parcelConnectNoLongerAvailable();
        }

        if (!DhlProduct::isValidProductCode($productCode)) {
            throw DhlAdapterException::invalidProductCode($productCode);
        }

        return DhlProduct::getByCode($productCode);
    }

    public function getTermsOfTrade(): ?Incoterm
    {
        if (($this->shipmentConfig['product'] ?? '') !== DhlProduct::CODE_DHL_EUROPAKET) {
            return null;
        }

        $incoterm = Incoterm::tryFrom($this->shipmentConfig['incotermEurope'] ?? '');
        if ($incoterm === null) {
            throw DhlAdapterException::shipmentConfigIsMissingTermsOfTrade();
        }

        return $incoterm;
    }

    public function getTypeOfShipment(): ?ShipmentType
    {
        return ShipmentType::tryFrom($this->shipmentConfig['typeOfShipment'] ?? '');
    }

    public function getExportDocumentsActive(): bool
    {
        return $this->getCustomsClearance() !== DhlCustomsClearance::None;
    }

    public function isPaperlessCustomsEnabled(): bool
    {
        return ($this->shipmentConfig['product'] ?? null) === DhlProduct::CODE_DHL_PAKET_INTERNATIONAL
            && $this->getCustomsClearance() === DhlCustomsClearance::PaperlessWithOwnCommercialInvoice;
    }

    private function getCustomsClearance(): DhlCustomsClearance
    {
        if (array_key_exists('customsClearance', $this->shipmentConfig)) {
            return DhlCustomsClearance::tryFrom($this->shipmentConfig['customsClearance'] ?? '') ?? DhlCustomsClearance::None;
        }

        // Return shipment configs keep the createExportDocuments flag.
        if ($this->shipmentConfig['createExportDocuments'] ?? false) {
            return DhlCustomsClearance::PrintedCustomsDeclaration;
        }

        return DhlCustomsClearance::None;
    }

    /**
     * @param ?DhlPrintFormat $carrierPrintFormat the print format of the carrier configuration, used unless the
     *     shipment config overrides it
     */
    public function getLabelRequestOptions(?DhlPrintFormat $carrierPrintFormat): DhlLabelRequestOptions
    {
        $printFormat = $this->shipmentConfig['labelPrintFormat'] ?? null;

        return new DhlLabelRequestOptions(
            mustEncode: (bool) $this->shipmentConfig['printOnlyIfCodeable'],
            printFormat: (is_string($printFormat) ? DhlPrintFormat::tryFrom($printFormat) : null) ?? $carrierPrintFormat,
        );
    }
}
