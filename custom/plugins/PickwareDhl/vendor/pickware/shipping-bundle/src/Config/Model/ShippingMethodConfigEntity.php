<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Config\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\CustomsInformation\Model\ShippingMethodConfigCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\OrderDocumentTransmission\OrderDocumentTransmissionConfiguration;
use Pickware\ShippingBundle\ParcelPacking\ParcelPackingConfiguration;
use Pickware\ShippingBundle\Privacy\PrivacyConfiguration;
use Pickware\ShippingBundle\Shipment\AddressConfiguration;
use Pickware\ShippingBundle\Shipment\CustomerReferenceConfiguration;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class ShippingMethodConfigEntity extends Entity
{
    use EntityIdTrait;

    protected ?ShippingMethodEntity $shippingMethod = null;
    protected string $shippingMethodId;
    protected ?CarrierEntity $carrier = null;
    protected string $carrierTechnicalName;

    /** @var array<string, mixed> */
    protected array $shipmentConfig;

    /** @var array<string, mixed> */
    protected array $storefrontConfig;

    /** @var array<string, mixed> */
    protected array $returnShipmentConfig;

    protected ParcelPackingConfiguration $parcelPackingConfiguration;
    protected PrivacyConfiguration $privacyConfiguration;
    protected AddressConfiguration $addressConfiguration;
    protected CustomerReferenceConfiguration $customerReferenceConfiguration;
    protected OrderDocumentTransmissionConfiguration $orderDocumentTransmissionConfiguration;
    protected ?ShippingMethodConfigCustomsIdentificationNumberCollection $customsIdentificationNumbers = null;

    public function getShippingMethod(): ShippingMethodEntity
    {
        if ($this->shippingMethod === null) {
            throw new AssociationNotLoadedException('shippingMethod', $this);
        }

        return $this->shippingMethod;
    }

    public function setShippingMethod(ShippingMethodEntity $shippingMethod): void
    {
        $this->shippingMethodId = $shippingMethod->getId();
        $this->shippingMethod = $shippingMethod;
    }

    public function getShippingMethodId(): string
    {
        return $this->shippingMethodId;
    }

    public function setShippingMethodId(string $shippingMethodId): void
    {
        if ($this->shippingMethod !== null && $this->shippingMethod->getId() !== $shippingMethodId) {
            $this->shippingMethod = null;
        }
        $this->shippingMethodId = $shippingMethodId;
    }

    public function getCarrier(): CarrierEntity
    {
        if ($this->carrier === null) {
            throw new AssociationNotLoadedException('carrier', $this);
        }

        return $this->carrier;
    }

    public function setCarrier(CarrierEntity $carrier): void
    {
        $this->carrier = $carrier;
        $this->carrierTechnicalName = $carrier->getTechnicalName();
    }

    public function getCarrierTechnicalName(): string
    {
        return $this->carrierTechnicalName;
    }

    public function setCarrierTechnicalName(string $carrierTechnicalName): void
    {
        if ($this->carrier !== null && $this->carrier->getTechnicalName() !== $carrierTechnicalName) {
            $this->carrier = null;
        }
        $this->carrierTechnicalName = $carrierTechnicalName;
    }

    /**
     * @return array<string, mixed>
     */
    public function getShipmentConfig(): array
    {
        return $this->shipmentConfig;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setShipmentConfig(array $config): void
    {
        $this->shipmentConfig = $config;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStorefrontConfig(): array
    {
        return $this->storefrontConfig;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setStorefrontConfig(array $config): void
    {
        $this->storefrontConfig = $config;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReturnShipmentConfig(): array
    {
        return $this->returnShipmentConfig;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setReturnShipmentConfig(array $config): void
    {
        $this->returnShipmentConfig = $config;
    }

    public function getParcelPackingConfiguration(): ParcelPackingConfiguration
    {
        return $this->parcelPackingConfiguration;
    }

    public function setParcelPackingConfiguration(ParcelPackingConfiguration $parcelPackingConfiguration): void
    {
        $this->parcelPackingConfiguration = $parcelPackingConfiguration;
    }

    public function getPrivacyConfiguration(): PrivacyConfiguration
    {
        return $this->privacyConfiguration;
    }

    public function setPrivacyConfiguration(PrivacyConfiguration $privacyConfiguration): void
    {
        $this->privacyConfiguration = $privacyConfiguration;
    }

    public function getAddressConfiguration(): AddressConfiguration
    {
        return $this->addressConfiguration;
    }

    public function setAddressConfiguration(AddressConfiguration $addressConfiguration): void
    {
        $this->addressConfiguration = $addressConfiguration;
    }

    public function getCustomerReferenceConfiguration(): CustomerReferenceConfiguration
    {
        return $this->customerReferenceConfiguration;
    }

    public function setCustomerReferenceConfiguration(
        CustomerReferenceConfiguration $customerReferenceConfiguration,
    ): void {
        $this->customerReferenceConfiguration = $customerReferenceConfiguration;
    }

    public function getOrderDocumentTransmissionConfiguration(): OrderDocumentTransmissionConfiguration
    {
        return $this->orderDocumentTransmissionConfiguration;
    }

    public function setOrderDocumentTransmissionConfiguration(
        OrderDocumentTransmissionConfiguration $orderDocumentTransmissionConfiguration,
    ): void {
        $this->orderDocumentTransmissionConfiguration = $orderDocumentTransmissionConfiguration;
    }

    public function getCustomsIdentificationNumbers(): ShippingMethodConfigCustomsIdentificationNumberCollection
    {
        if (!$this->customsIdentificationNumbers) {
            throw new AssociationNotLoadedException('customsIdentificationNumbers', $this);
        }

        return $this->customsIdentificationNumbers;
    }

    public function setCustomsIdentificationNumbers(
        ShippingMethodConfigCustomsIdentificationNumberCollection $customsIdentificationNumbers,
    ): void {
        $this->customsIdentificationNumbers = $customsIdentificationNumbers;
    }
}
