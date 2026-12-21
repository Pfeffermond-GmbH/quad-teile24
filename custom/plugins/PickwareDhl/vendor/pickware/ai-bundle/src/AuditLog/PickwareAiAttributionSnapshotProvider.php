<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AuditLog;

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\AiBundle\Attribution\PickwareAiAttributionType;
use Pickware\AuditLogBundle\Attribution\AttributionSnapshotProvider;
use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Context;

class PickwareAiAttributionSnapshotProvider implements AttributionSnapshotProvider
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function getAttributionTypes(): array
    {
        return [
            PickwareAiAttributionType::AGENT,
            PickwareAiAttributionType::CHAT,
        ];
    }

    public function createSnapshot(string $type, ?string $id, Context $context): ?array
    {
        if ($id === null) {
            return null;
        }

        return match ($type) {
            PickwareAiAttributionType::AGENT => $this->createAgentSnapshot($id, $context),
            default => null,
        };
    }

    /**
     * @return array{label: array<string, string>}|null
     */
    private function createAgentSnapshot(string $agentId, Context $context): ?array
    {
        /** @var AgentEntity|null $agent */
        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);
        if ($agent === null) {
            return null;
        }

        return ['label' => $agent->getLabel()->jsonSerialize()];
    }
}
