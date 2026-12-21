<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumber;
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumberType;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class CustomsIdentificationNumberEntity extends Entity
{
    use EntityIdTrait;

    protected CustomsIdentificationNumberType $type;
    protected string $issuerCountryIsoCode;
    protected string $number;
    protected ?SenderCustomsIdentificationNumberCollection $senderCustomsIdentificationNumbers = null;
    protected ?ShippingMethodConfigCustomsIdentificationNumberCollection $shippingMethodConfigCustomsIdentificationNumbers = null;
    protected ?CustomerCustomsIdentificationNumberCollection $customerCustomsIdentificationNumbers = null;
    protected ?OrderAddressCustomsIdentificationNumberCollection $orderAddressCustomsIdentificationNumbers = null;

    public function getType(): CustomsIdentificationNumberType
    {
        return $this->type;
    }

    public function setType(CustomsIdentificationNumberType $type): void
    {
        $this->type = $type;
    }

    public function getIssuerCountryIsoCode(): string
    {
        return $this->issuerCountryIsoCode;
    }

    public function setIssuerCountryIsoCode(string $issuerCountryIsoCode): void
    {
        $this->issuerCountryIsoCode = $issuerCountryIsoCode;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function setNumber(string $number): void
    {
        $this->number = $number;
    }

    public function toCustomsIdentificationNumber(): CustomsIdentificationNumber
    {
        return new CustomsIdentificationNumber(
            type: $this->type,
            issuerCountryIsoCode: $this->issuerCountryIsoCode,
            number: $this->number,
        );
    }

    public function getSenderCustomsIdentificationNumbers(): SenderCustomsIdentificationNumberCollection
    {
        if (!$this->senderCustomsIdentificationNumbers) {
            throw new AssociationNotLoadedException('senderCustomsIdentificationNumbers', $this);
        }

        return $this->senderCustomsIdentificationNumbers;
    }

    public function setSenderCustomsIdentificationNumbers(
        SenderCustomsIdentificationNumberCollection $senderCustomsIdentificationNumbers,
    ): void {
        $this->senderCustomsIdentificationNumbers = $senderCustomsIdentificationNumbers;
    }

    public function getShippingMethodConfigCustomsIdentificationNumbers(): ShippingMethodConfigCustomsIdentificationNumberCollection
    {
        if (!$this->shippingMethodConfigCustomsIdentificationNumbers) {
            throw new AssociationNotLoadedException('shippingMethodConfigCustomsIdentificationNumbers', $this);
        }

        return $this->shippingMethodConfigCustomsIdentificationNumbers;
    }

    public function setShippingMethodConfigCustomsIdentificationNumbers(
        ShippingMethodConfigCustomsIdentificationNumberCollection $shippingMethodConfigCustomsIdentificationNumbers,
    ): void {
        $this->shippingMethodConfigCustomsIdentificationNumbers = $shippingMethodConfigCustomsIdentificationNumbers;
    }

    public function getCustomerCustomsIdentificationNumbers(): CustomerCustomsIdentificationNumberCollection
    {
        if (!$this->customerCustomsIdentificationNumbers) {
            throw new AssociationNotLoadedException('customerCustomsIdentificationNumbers', $this);
        }

        return $this->customerCustomsIdentificationNumbers;
    }

    public function setCustomerCustomsIdentificationNumbers(
        CustomerCustomsIdentificationNumberCollection $customerCustomsIdentificationNumbers,
    ): void {
        $this->customerCustomsIdentificationNumbers = $customerCustomsIdentificationNumbers;
    }

    public function getOrderAddressCustomsIdentificationNumbers(): OrderAddressCustomsIdentificationNumberCollection
    {
        if (!$this->orderAddressCustomsIdentificationNumbers) {
            throw new AssociationNotLoadedException('orderAddressCustomsIdentificationNumbers', $this);
        }

        return $this->orderAddressCustomsIdentificationNumbers;
    }

    public function setOrderAddressCustomsIdentificationNumbers(
        OrderAddressCustomsIdentificationNumberCollection $orderAddressCustomsIdentificationNumbers,
    ): void {
        $this->orderAddressCustomsIdentificationNumbers = $orderAddressCustomsIdentificationNumbers;
    }
}
