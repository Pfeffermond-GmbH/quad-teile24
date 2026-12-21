<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration;

readonly class ParcelHydrationConfiguration
{
    /**
     * @param list<array{productId: string, quantity: int}>|null $filterProducts Products to filter the parcel items
     *     by. If null, all products in the order will be included.
     * @param array<string, int>|null $orderLineItemQuantities A map of order line item id to the quantity to
     *     include. When set, the parcel contains only these order line items with the given quantities. If null,
     *     no order-line-item-based filtering is applied.
     * @param ?string $destinationCountryIsoCode ISO 3166-1 alpha-2 code of the country the parcel is shipped to
     */
    public function __construct(
        private ?array $filterProducts,
        private ?array $orderLineItemQuantities = null,
        private ?string $destinationCountryIsoCode = null,
    ) {}

    /**
     * @return list<array{productId: string, quantity: int}>|null
     */
    public function getFilterProducts(): ?array
    {
        return $this->filterProducts;
    }

    /**
     * @return array<string, int>|null
     */
    public function getOrderLineItemQuantities(): ?array
    {
        return $this->orderLineItemQuantities;
    }

    public function getDestinationCountryIsoCode(): ?string
    {
        return $this->destinationCountryIsoCode;
    }
}
