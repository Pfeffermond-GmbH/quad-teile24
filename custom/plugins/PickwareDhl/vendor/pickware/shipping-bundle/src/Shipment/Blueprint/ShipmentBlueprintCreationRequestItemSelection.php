<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Blueprint;

use LogicException;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class ShipmentBlueprintCreationRequestItemSelection
{
    /**
     * @param array<string, int>|null $orderLineItemQuantities
     * @param array<string, int>|null $productQuantities
     */
    private function __construct(
        private ?array $orderLineItemQuantities,
        private ?array $productQuantities = null,
    ) {}

    public static function all(): self
    {
        return new self(
            orderLineItemQuantities: null,
        );
    }

    public static function none(): self
    {
        return new self(
            orderLineItemQuantities: [],
        );
    }

    /**
     * @param array<string, int> $orderLineItemQuantities
     */
    public static function byOrderLineItemQuantities(array $orderLineItemQuantities): self
    {
        if ($orderLineItemQuantities === []) {
            throw ShipmentException::emptyOrderLineItemQuantities();
        }

        return new self(
            orderLineItemQuantities: $orderLineItemQuantities,
        );
    }

    /**
     * Selects products by their quantities for a blueprint without an order.
     *
     * @param array<string, int> $productQuantities
     */
    public static function byProductQuantities(array $productQuantities): self
    {
        if ($productQuantities === []) {
            throw new LogicException('A product selection must contain at least one product.');
        }

        return new self(
            orderLineItemQuantities: null,
            productQuantities: $productQuantities,
        );
    }

    /**
     * @return array<string, int>|null
     */
    public function getProductQuantities(): ?array
    {
        return $this->productQuantities;
    }

    /**
     * @return array<string, int>|null
     */
    public function getOrderLineItemQuantities(): ?array
    {
        return $this->orderLineItemQuantities;
    }
}
