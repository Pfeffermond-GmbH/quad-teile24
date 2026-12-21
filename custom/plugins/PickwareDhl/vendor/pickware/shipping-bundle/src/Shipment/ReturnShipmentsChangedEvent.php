<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\NestedEvent;

class ReturnShipmentsChangedEvent extends NestedEvent
{
    /**
     * @param string[] $shipmentIds
     */
    public function __construct(
        private readonly array $shipmentIds,
        private readonly Context $context,
    ) {}

    /**
     * @return string[]
     */
    public function getShipmentIds(): array
    {
        return $this->shipmentIds;
    }

    public function getContext(): Context
    {
        return $this->context;
    }
}
