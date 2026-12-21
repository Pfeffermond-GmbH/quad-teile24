<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\EntitySnapshotGeneration;

use Pickware\DalBundle\EntityManager;
use Shopware\Core\Checkout\Shipping\ShippingMethodCollection;
use Shopware\Core\Checkout\Shipping\ShippingMethodDefinition;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Framework\Context;

/**
 * @phpstan-type ShippingMethodSnapshot array{name: ?string}
 * @implements EntitySnapshotGenerator<ShippingMethodSnapshot>
 */
#[AsEntitySnapshotGenerator(entityClass: ShippingMethodDefinition::class)]
class ShippingMethodSnapshotGenerator implements EntitySnapshotGenerator
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function generateSnapshots(array $ids, Context $context): array
    {
        /** @var ShippingMethodCollection $shippingMethods */
        $shippingMethods = $this->entityManager->findBy(
            ShippingMethodDefinition::class,
            ['id' => $ids],
            $context,
        );

        return $shippingMethods->map(fn(ShippingMethodEntity $shippingMethod) => [
            'name' => $shippingMethod->getTranslation('name') ?? $shippingMethod->getName(),
        ]);
    }
}
