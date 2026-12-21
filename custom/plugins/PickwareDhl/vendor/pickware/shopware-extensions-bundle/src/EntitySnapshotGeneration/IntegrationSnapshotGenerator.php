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
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Integration\IntegrationCollection;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\Integration\IntegrationEntity;

/**
 * @phpstan-type IntegrationSnapshot array{label: string}
 * @implements EntitySnapshotGenerator<IntegrationSnapshot>
 */
#[AsEntitySnapshotGenerator(entityClass: IntegrationDefinition::class)]
class IntegrationSnapshotGenerator implements EntitySnapshotGenerator
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    /**
     * @param list<string> $ids
     */
    public function generateSnapshots(array $ids, Context $context): array
    {
        /** @var IntegrationCollection $integrations */
        $integrations = $this->entityManager->findBy(
            IntegrationDefinition::class,
            ['id' => $ids],
            $context,
        );

        return $integrations->map(fn(IntegrationEntity $integration) => [
            'label' => $integration->getLabel(),
        ]);
    }
}
