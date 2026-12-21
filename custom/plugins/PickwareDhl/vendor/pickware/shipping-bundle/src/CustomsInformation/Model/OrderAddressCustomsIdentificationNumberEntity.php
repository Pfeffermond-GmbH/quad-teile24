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
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class OrderAddressCustomsIdentificationNumberEntity extends Entity
{
    use EntityIdTrait;

    protected string $customsIdentificationNumberId;
    protected ?CustomsIdentificationNumberEntity $customsIdentificationNumber = null;
    protected string $orderAddressId;
    protected string $orderAddressVersionId;
    protected ?OrderAddressEntity $orderAddress = null;

    public function getCustomsIdentificationNumberId(): string
    {
        return $this->customsIdentificationNumberId;
    }

    public function setCustomsIdentificationNumberId(string $customsIdentificationNumberId): void
    {
        if (
            $this->customsIdentificationNumber
            && $this->customsIdentificationNumber->getId() !== $customsIdentificationNumberId
        ) {
            $this->customsIdentificationNumber = null;
        }
        $this->customsIdentificationNumberId = $customsIdentificationNumberId;
    }

    public function getCustomsIdentificationNumber(): CustomsIdentificationNumberEntity
    {
        if (!$this->customsIdentificationNumber) {
            throw new AssociationNotLoadedException('customsIdentificationNumber', $this);
        }

        return $this->customsIdentificationNumber;
    }

    public function setCustomsIdentificationNumber(CustomsIdentificationNumberEntity $customsIdentificationNumber): void
    {
        $this->customsIdentificationNumberId = $customsIdentificationNumber->getId();
        $this->customsIdentificationNumber = $customsIdentificationNumber;
    }

    public function getOrderAddressId(): string
    {
        return $this->orderAddressId;
    }

    public function setOrderAddressId(string $orderAddressId): void
    {
        if ($this->orderAddress && $this->orderAddress->getId() !== $orderAddressId) {
            $this->orderAddress = null;
        }
        $this->orderAddressId = $orderAddressId;
    }

    public function getOrderAddressVersionId(): string
    {
        return $this->orderAddressVersionId;
    }

    public function setOrderAddressVersionId(string $orderAddressVersionId): void
    {
        if ($this->orderAddress && $this->orderAddress->getVersionId() !== $orderAddressVersionId) {
            $this->orderAddress = null;
        }
        $this->orderAddressVersionId = $orderAddressVersionId;
    }

    public function getOrderAddress(): OrderAddressEntity
    {
        if (!$this->orderAddress) {
            throw new AssociationNotLoadedException('orderAddress', $this);
        }

        return $this->orderAddress;
    }

    public function setOrderAddress(OrderAddressEntity $orderAddress): void
    {
        $this->orderAddressId = $orderAddress->getId();
        $this->orderAddressVersionId = $orderAddress->getVersionId();
        $this->orderAddress = $orderAddress;
    }
}
