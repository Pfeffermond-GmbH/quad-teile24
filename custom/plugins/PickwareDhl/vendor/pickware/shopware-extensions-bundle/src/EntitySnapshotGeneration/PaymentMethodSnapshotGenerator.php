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
use Shopware\Core\Checkout\Payment\PaymentMethodCollection;
use Shopware\Core\Checkout\Payment\PaymentMethodDefinition;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Framework\Context;

/**
 * @phpstan-type PaymentMethodSnapshot array{name: ?string}
 * @implements EntitySnapshotGenerator<PaymentMethodSnapshot>
 */
#[AsEntitySnapshotGenerator(entityClass: PaymentMethodDefinition::class)]
class PaymentMethodSnapshotGenerator implements EntitySnapshotGenerator
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function generateSnapshots(array $ids, Context $context): array
    {
        /** @var PaymentMethodCollection $paymentMethods */
        $paymentMethods = $this->entityManager->findBy(
            PaymentMethodDefinition::class,
            ['id' => $ids],
            $context,
        );

        return $paymentMethods->map(fn(PaymentMethodEntity $paymentMethod) => [
            'name' => $paymentMethod->getTranslation('name') ?? $paymentMethod->getName(),
        ]);
    }
}
