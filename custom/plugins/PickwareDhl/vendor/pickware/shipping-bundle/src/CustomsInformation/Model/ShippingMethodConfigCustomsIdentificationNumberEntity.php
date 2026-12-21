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
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class ShippingMethodConfigCustomsIdentificationNumberEntity extends Entity
{
    use EntityIdTrait;

    protected string $customsIdentificationNumberId;
    protected ?CustomsIdentificationNumberEntity $customsIdentificationNumber = null;
    protected string $shippingMethodConfigId;
    protected ?ShippingMethodConfigEntity $shippingMethodConfig = null;
    protected ShippingMethodConfigAddressRole $addressRole;

    public function getAddressRole(): ShippingMethodConfigAddressRole
    {
        return $this->addressRole;
    }

    public function setAddressRole(ShippingMethodConfigAddressRole $addressRole): void
    {
        $this->addressRole = $addressRole;
    }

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

    public function getShippingMethodConfigId(): string
    {
        return $this->shippingMethodConfigId;
    }

    public function setShippingMethodConfigId(string $shippingMethodConfigId): void
    {
        if ($this->shippingMethodConfig && $this->shippingMethodConfig->getId() !== $shippingMethodConfigId) {
            $this->shippingMethodConfig = null;
        }
        $this->shippingMethodConfigId = $shippingMethodConfigId;
    }

    public function getShippingMethodConfig(): ShippingMethodConfigEntity
    {
        if (!$this->shippingMethodConfig) {
            throw new AssociationNotLoadedException('shippingMethodConfig', $this);
        }

        return $this->shippingMethodConfig;
    }

    public function setShippingMethodConfig(ShippingMethodConfigEntity $shippingMethodConfig): void
    {
        $this->shippingMethodConfigId = $shippingMethodConfig->getId();
        $this->shippingMethodConfig = $shippingMethodConfig;
    }
}
