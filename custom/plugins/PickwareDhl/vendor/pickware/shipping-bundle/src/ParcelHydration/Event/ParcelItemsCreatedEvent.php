<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration\Event;

use Pickware\ShippingBundle\ParcelHydration\OrderLineItemParcelMapping;
use Shopware\Core\Framework\Context;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched once the parcel items were created from the products of the order line items, so that carriers can add
 * their own information from the products to the parcel items, e.g. as carrier attributes.
 */
class ParcelItemsCreatedEvent extends Event
{
    /**
     * @param list<OrderLineItemParcelMapping> $orderLineItemParcelMappings only mappings with a parcel item and a product
     */
    public function __construct(
        private readonly array $orderLineItemParcelMappings,
        private readonly Context $context,
    ) {}

    /**
     * @return list<OrderLineItemParcelMapping>
     */
    public function getOrderLineItemParcelMappings(): array
    {
        return $this->orderLineItemParcelMappings;
    }

    public function getContext(): Context
    {
        return $this->context;
    }
}
