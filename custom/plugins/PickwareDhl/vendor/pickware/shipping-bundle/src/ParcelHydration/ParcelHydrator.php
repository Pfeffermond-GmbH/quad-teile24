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

use Pickware\DalBundle\ContextFactory;
use Pickware\ShippingBundle\Parcel\Parcel;
use Shopware\Core\Framework\Context;

class ParcelHydrator
{
    public function __construct(
        private readonly ContextFactory $contextFactory,
        private readonly ParcelItemHydrator $parcelItemHydrator,
    ) {}

    public function hydrateParcelFromOrder(
        string $orderId,
        ParcelHydrationConfiguration $config,
        Context $context,
    ): Parcel {
        // Consider inheritance when fetching products for inherited fields (e.g. name, weight)
        $orderContext = $this->contextFactory->deriveOrderContext($orderId, $context);
        $orderContext->setConsiderInheritance(true);

        $parcel = new Parcel();
        $parcelItems = $this->parcelItemHydrator->hydrateParcelItemsFromOrder($orderId, $config, $orderContext);
        $parcel->setItems($parcelItems);

        return $parcel;
    }

    /**
     * @param array<string, int> $productQuantities
     */
    public function hydrateParcelFromProducts(
        array $productQuantities,
        ParcelHydrationConfiguration $config,
        string $salesChannelId,
        Context $context,
    ): Parcel {
        $parcel = new Parcel();
        $parcel->setItems($context->enableInheritance(
            fn(Context $inheritanceContext) => $this->parcelItemHydrator->hydrateParcelItemsFromProducts(
                $productQuantities,
                $config,
                $salesChannelId,
                $inheritanceContext,
            ),
        ));

        return $parcel;
    }
}
