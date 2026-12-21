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
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class CustomerCustomsIdentificationNumberEntity extends Entity
{
    use EntityIdTrait;

    protected string $customsIdentificationNumberId;
    protected ?CustomsIdentificationNumberEntity $customsIdentificationNumber = null;
    protected string $customerId;
    protected ?CustomerEntity $customer = null;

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

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function setCustomerId(string $customerId): void
    {
        if ($this->customer && $this->customer->getId() !== $customerId) {
            $this->customer = null;
        }
        $this->customerId = $customerId;
    }

    public function getCustomer(): CustomerEntity
    {
        if (!$this->customer) {
            throw new AssociationNotLoadedException('customer', $this);
        }

        return $this->customer;
    }

    public function setCustomer(CustomerEntity $customer): void
    {
        $this->customerId = $customer->getId();
        $this->customer = $customer;
    }
}
