<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\McpTool;

use Mcp\Exception\ToolCallException;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\EntityManagerException;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class ActiveReturnShipmentLookup
{
    public function __construct(private readonly EntityManager $entityManager) {}

    public function assertOrderExists(string $orderId, Context $context): void
    {
        try {
            $this->entityManager->getByPrimaryKey(OrderDefinition::class, $orderId, $context);
        } catch (EntityManagerException $e) {
            throw new ToolCallException(sprintf('Order with ID %s not found.', $orderId), 0, $e);
        }
    }

    /** @return list<string> */
    public function getActiveReturnShipmentIds(string $orderId, Context $context, ?string $shipmentId = null): array
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('orders.id', $orderId))
            ->addFilter(new EqualsFilter('cancelled', false))
            ->addFilter(new EqualsFilter('isReturnShipment', true));

        if ($shipmentId !== null) {
            $criteria->addFilter(new EqualsFilter('id', $shipmentId));
        }

        /** @var list<string> $shipmentIds */
        $shipmentIds = $this->entityManager->findIdsBy(ShipmentDefinition::class, $criteria, $context);

        return $shipmentIds;
    }
}
