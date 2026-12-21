<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

class ShipmentOrderMappingEntity extends Entity
{
    protected string $shipmentId;
    protected ?ShipmentEntity $shipment = null;
    protected string $orderId;
    protected string $orderVersionId;
    protected ?OrderEntity $order = null;

    public function getShipmentId(): string
    {
        return $this->shipmentId;
    }

    public function setShipmentId(string $shipmentId): void
    {
        if ($this->shipment && $this->shipment->getId() !== $shipmentId) {
            $this->shipment = null;
        }
        $this->shipmentId = $shipmentId;
    }

    public function getShipment(): ShipmentEntity
    {
        if (!$this->shipment) {
            throw new AssociationNotLoadedException('shipment', $this);
        }

        return $this->shipment;
    }

    public function setShipment(ShipmentEntity $shipment): void
    {
        $this->shipment = $shipment;
        $this->shipmentId = $shipment->getId();
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function setOrderId(string $orderId): void
    {
        if ($this->order && $this->order->getId() !== $orderId) {
            $this->order = null;
        }
        $this->orderId = $orderId;
    }

    public function getOrderVersionId(): string
    {
        return $this->orderVersionId;
    }

    public function setOrderVersionId(string $orderVersionId): void
    {
        $this->orderVersionId = $orderVersionId;
    }

    public function getOrder(): OrderEntity
    {
        if (!$this->order) {
            throw new AssociationNotLoadedException('order', $this);
        }

        return $this->order;
    }

    public function setOrder(OrderEntity $order): void
    {
        $this->order = $order;
        $this->orderId = $order->getId();
    }
}
