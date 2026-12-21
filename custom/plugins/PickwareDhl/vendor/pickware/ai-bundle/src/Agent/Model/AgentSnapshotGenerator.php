<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Model;

use Pickware\DalBundle\EntityManager;
use Pickware\ShopwareExtensionsBundle\EntitySnapshotGeneration\AsEntitySnapshotGenerator;
use Pickware\ShopwareExtensionsBundle\EntitySnapshotGeneration\EntitySnapshotGenerator;
use Shopware\Core\Framework\Context;

/**
 * @phpstan-type AgentSnapshot array{label: array<string, string>}
 * @implements EntitySnapshotGenerator<AgentSnapshot>
 */
#[AsEntitySnapshotGenerator(entityClass: AgentDefinition::class)]
class AgentSnapshotGenerator implements EntitySnapshotGenerator
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function generateSnapshots(array $ids, Context $context): array
    {
        return $this->entityManager->findBy(
            AgentDefinition::class,
            ['id' => $ids],
            $context,
        )->map(fn(AgentEntity $agent) => [
            'label' => $agent->getLabel()->jsonSerialize(),
        ]);
    }
}
