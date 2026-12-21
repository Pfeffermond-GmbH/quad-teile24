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
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

class SenderCustomsIdentificationNumberEntity extends Entity
{
    use EntityIdTrait;

    protected string $customsIdentificationNumberId;
    protected ?CustomsIdentificationNumberEntity $customsIdentificationNumber = null;
    protected ?string $salesChannelId = null;
    protected ?SalesChannelEntity $salesChannel = null;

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

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }

    public function setSalesChannelId(?string $salesChannelId): void
    {
        if ($this->salesChannel && $this->salesChannel->getId() !== $salesChannelId) {
            $this->salesChannel = null;
        }
        $this->salesChannelId = $salesChannelId;
    }

    public function getSalesChannel(): ?SalesChannelEntity
    {
        if ($this->salesChannelId !== null && !$this->salesChannel) {
            throw new AssociationNotLoadedException('salesChannel', $this);
        }

        return $this->salesChannel;
    }

    public function setSalesChannel(SalesChannelEntity $salesChannel): void
    {
        $this->salesChannelId = $salesChannel->getId();
        $this->salesChannel = $salesChannel;
    }
}
