<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

class CarrierConfigurationEntity extends Entity
{
    use EntityIdTrait;

    protected string $carrierTechnicalName;
    protected ?CarrierEntity $carrier = null;
    protected ?string $salesChannelId = null;
    protected ?SalesChannelEntity $salesChannel = null;
    protected string $configurationKey;

    /**
     * @var array{_value: mixed}
     */
    protected array $configurationValue;

    public function getCarrierTechnicalName(): string
    {
        return $this->carrierTechnicalName;
    }

    public function setCarrierTechnicalName(string $carrierTechnicalName): void
    {
        $this->carrierTechnicalName = $carrierTechnicalName;
    }

    public function getCarrier(): CarrierEntity
    {
        if (!$this->carrier) {
            throw new AssociationNotLoadedException('carrier', $this);
        }

        return $this->carrier;
    }

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }

    public function setSalesChannelId(?string $salesChannelId): void
    {
        $this->salesChannelId = $salesChannelId;
    }

    public function getSalesChannel(): ?SalesChannelEntity
    {
        if ($this->salesChannelId && !$this->salesChannel) {
            throw new AssociationNotLoadedException('salesChannel', $this);
        }

        return $this->salesChannel;
    }

    public function getConfigurationKey(): string
    {
        return $this->configurationKey;
    }

    public function setConfigurationKey(string $configurationKey): void
    {
        $this->configurationKey = $configurationKey;
    }

    /**
     * @return array{_value: mixed}
     */
    public function getConfigurationValue(): array
    {
        return $this->configurationValue;
    }

    /**
     * @param array{_value: mixed} $configurationValue
     */
    public function setConfigurationValue(array $configurationValue): void
    {
        $this->configurationValue = $configurationValue;
    }
}
