<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\ShippingBundle\ParcelPacking\ParcelPackingConfiguration;
use Shopware\Core\Content\MailTemplate\Aggregate\MailTemplateType\MailTemplateTypeEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * @phpstan-type ConfigOptions array{elements?: list<array<string, mixed>>}
 */
class CarrierEntity extends Entity
{
    protected string $technicalName;
    protected string $name;
    protected string $abbreviation;
    protected string $configDomain;
    protected int $batchSize;

    /** @var list<string>|null */
    protected ?array $capabilities;

    protected ?int $maxCustomerReferenceLength;

    /** @var list<string>|null */
    protected ?array $transmittableOrderDocumentTypeTechnicalNames;

    protected bool $active;

    /** @var array<string, mixed> */
    protected array $shipmentConfigDefaultValues;

    /** @var ConfigOptions */
    protected array $shipmentConfigOptions;

    /** @var array<string, mixed> */
    protected array $storefrontConfigDefaultValues;

    /** @var ConfigOptions */
    protected array $storefrontConfigOptions;

    /** @var array<string, mixed> */
    protected array $returnShipmentConfigDefaultValues;

    /** @var ConfigOptions */
    protected array $returnShipmentConfigOptions;

    protected ParcelPackingConfiguration $defaultParcelPackingConfiguration;
    protected ?MailTemplateTypeEntity $returnLabelMailTemplateType = null;
    protected ?string $returnLabelMailTemplateTypeTechnicalName;
    protected bool $supportsSenderAddressForShipments;
    protected bool $supportsReceiverAddressForShipments;
    protected bool $supportsReceiverAddressForReturnShipments;
    protected bool $supportsImporterOfRecordsAddress;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $configurationDescription = null;

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
        $this->_uniqueIdentifier = $technicalName;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getAbbreviation(): string
    {
        return $this->abbreviation;
    }

    public function setAbbreviation(string $abbreviation): void
    {
        $this->abbreviation = $abbreviation;
    }

    public function getConfigDomain(): string
    {
        return $this->configDomain;
    }

    public function setConfigDomain(string $configDomain): void
    {
        $this->configDomain = $configDomain;
    }

    public function getBatchSize(): int
    {
        return $this->batchSize;
    }

    public function setBatchSize(int $batchSize): void
    {
        $this->batchSize = $batchSize;
    }

    /**
     * @return array<string, mixed>
     */
    public function getShipmentConfigDefaultValues(): array
    {
        return $this->shipmentConfigDefaultValues;
    }

    /**
     * @param array<string, mixed> $configDefaultValues
     */
    public function setShipmentConfigDefaultValues(array $configDefaultValues): void
    {
        $this->shipmentConfigDefaultValues = $configDefaultValues;
    }

    /**
     * @return ConfigOptions
     */
    public function getShipmentConfigOptions(): array
    {
        return $this->shipmentConfigOptions;
    }

    /**
     * @param ConfigOptions $configOptions
     */
    public function setShipmentConfigOptions(array $configOptions): void
    {
        $this->shipmentConfigOptions = $configOptions;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStorefrontConfigDefaultValues(): array
    {
        return $this->storefrontConfigDefaultValues;
    }

    /**
     * @param array<string, mixed> $configDefaultValues
     */
    public function setStorefrontConfigDefaultValues(array $configDefaultValues): void
    {
        $this->storefrontConfigDefaultValues = $configDefaultValues;
    }

    /**
     * @return ConfigOptions
     */
    public function getStorefrontConfigOptions(): array
    {
        return $this->storefrontConfigOptions;
    }

    /**
     * @param ConfigOptions $configOptions
     */
    public function setStorefrontConfigOptions(array $configOptions): void
    {
        $this->storefrontConfigOptions = $configOptions;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReturnShipmentConfigDefaultValues(): array
    {
        return $this->returnShipmentConfigDefaultValues;
    }

    /**
     * @param array<string, mixed> $configDefaultValues
     */
    public function setReturnShipmentConfigDefaultValues(array $configDefaultValues): void
    {
        $this->returnShipmentConfigDefaultValues = $configDefaultValues;
    }

    /**
     * @return ConfigOptions
     */
    public function getReturnShipmentConfigOptions(): array
    {
        return $this->returnShipmentConfigOptions;
    }

    /**
     * @param ConfigOptions $configOptions
     */
    public function setReturnShipmentConfigOptions(array $configOptions): void
    {
        $this->returnShipmentConfigOptions = $configOptions;
    }

    public function getDefaultParcelPackingConfiguration(): ParcelPackingConfiguration
    {
        return $this->defaultParcelPackingConfiguration;
    }

    public function setDefaultParcelPackingConfiguration(
        ParcelPackingConfiguration $defaultParcelPackingConfiguration,
    ): void {
        $this->defaultParcelPackingConfiguration = $defaultParcelPackingConfiguration;
    }

    /**
     * @return list<string>|null
     */
    public function getCapabilities(): ?array
    {
        return $this->capabilities;
    }

    /**
     * @param list<string>|null $capabilities
     */
    public function setCapabilities(?array $capabilities): void
    {
        $this->capabilities = $capabilities;
    }

    /**
     * @return list<string>|null
     */
    public function getTransmittableOrderDocumentTypeTechnicalNames(): ?array
    {
        return $this->transmittableOrderDocumentTypeTechnicalNames;
    }

    /**
     * @param list<string>|null $transmittableOrderDocumentTypeTechnicalNames
     */
    public function setTransmittableOrderDocumentTypeTechnicalNames(
        ?array $transmittableOrderDocumentTypeTechnicalNames,
    ): void {
        $this->transmittableOrderDocumentTypeTechnicalNames = $transmittableOrderDocumentTypeTechnicalNames;
    }

    public function getMaxCustomerReferenceLength(): ?int
    {
        return $this->maxCustomerReferenceLength;
    }

    public function setMaxCustomerReferenceLength(?int $maxCustomerReferenceLength): void
    {
        $this->maxCustomerReferenceLength = $maxCustomerReferenceLength;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getReturnLabelMailTemplateTypeTechnicalName(): ?string
    {
        return $this->returnLabelMailTemplateTypeTechnicalName;
    }

    public function setReturnLabelMailTemplateTypeTechnicalName(?string $returnLabelMailTemplateTypeTechnicalName): void
    {
        if (
            $this->returnLabelMailTemplateType
            && $this->returnLabelMailTemplateType->getTechnicalName() !== $returnLabelMailTemplateTypeTechnicalName
        ) {
            $this->returnLabelMailTemplateType = null;
        }
        $this->returnLabelMailTemplateTypeTechnicalName = $returnLabelMailTemplateTypeTechnicalName;
    }

    public function getReturnLabelMailTemplateType(): ?MailTemplateTypeEntity
    {
        if (!$this->returnLabelMailTemplateType && $this->returnLabelMailTemplateTypeTechnicalName) {
            throw new AssociationNotLoadedException('returnLabelMailTemplateType', $this);
        }

        return $this->returnLabelMailTemplateType;
    }

    public function setReturnLabelMailTemplateType(?MailTemplateTypeEntity $returnLabelMailTemplateType): void
    {
        if ($returnLabelMailTemplateType) {
            $this->returnLabelMailTemplateTypeTechnicalName = $returnLabelMailTemplateType->getTechnicalName();
        }
        $this->returnLabelMailTemplateType = $returnLabelMailTemplateType;
    }

    public function getSupportsSenderAddressForShipments(): bool
    {
        return $this->supportsSenderAddressForShipments;
    }

    public function setSupportsSenderAddressForShipments(bool $supportsSenderAddressForShipments): void
    {
        $this->supportsSenderAddressForShipments = $supportsSenderAddressForShipments;
    }

    public function getSupportsReceiverAddressForShipments(): bool
    {
        return $this->supportsReceiverAddressForShipments;
    }

    public function setSupportsReceiverAddressForShipments(bool $supportsReceiverAddressForShipments): void
    {
        $this->supportsReceiverAddressForShipments = $supportsReceiverAddressForShipments;
    }

    public function getSupportsReceiverAddressForReturnShipments(): bool
    {
        return $this->supportsReceiverAddressForReturnShipments;
    }

    public function setSupportsReceiverAddressForReturnShipments(bool $supportsReceiverAddressForReturnShipments): void
    {
        $this->supportsReceiverAddressForReturnShipments = $supportsReceiverAddressForReturnShipments;
    }

    public function getSupportsImporterOfRecordsAddress(): bool
    {
        return $this->supportsImporterOfRecordsAddress;
    }

    public function setSupportsImporterOfRecordsAddress(bool $supportsImporterOfRecordsAddress): void
    {
        $this->supportsImporterOfRecordsAddress = $supportsImporterOfRecordsAddress;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getConfigurationDescription(): ?array
    {
        return $this->configurationDescription;
    }

    /**
     * @param array<string, mixed>|null $configurationDescription
     */
    public function setConfigurationDescription(?array $configurationDescription): void
    {
        $this->configurationDescription = $configurationDescription;
    }
}
