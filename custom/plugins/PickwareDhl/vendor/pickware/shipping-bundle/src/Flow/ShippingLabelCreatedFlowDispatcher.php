<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Flow;

use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\Shipment\Model\ShipmentCollection;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Shopware\Core\Framework\Context;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class ShippingLabelCreatedFlowDispatcher
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @param list<string> $shipmentIds
     */
    public function dispatchForShipments(array $shipmentIds, Context $context): void
    {
        /** @var ShipmentCollection $shipments */
        $shipments = $this->entityManager->findBy(
            ShipmentDefinition::class,
            [
                'id' => $shipmentIds,
                'isReturnShipment' => false,
            ],
            $context,
            ['orders'],
        );

        $shipmentIdsByOrderId = [];
        foreach ($shipments as $shipment) {
            foreach ($shipment->getOrders() as $order) {
                $shipmentIdsByOrderId[$order->getId()][] = $shipment->getId();
            }
        }

        foreach ($shipmentIdsByOrderId as $orderId => $shipmentIdsOfOrder) {
            $this->eventDispatcher->dispatch(new ShippingLabelCreatedEvent($context, $orderId, $shipmentIdsOfOrder));
        }
    }
}
