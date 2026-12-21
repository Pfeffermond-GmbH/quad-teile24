<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Shopware\Core\Framework\Uuid\Uuid;

class AgentIntegrationResolver
{
    private const WAITING_FOR_OWN_INTEGRATION_CONDITION = '`id` != :pickwareAgentId AND `integration_id` IS NULL';

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findAgentIdOfIntegration(string $integrationId): ?string
    {
        $agentId = $this->connection->fetchOne(
            'SELECT LOWER(HEX(`id`)) FROM `pickware_ai_agent` WHERE `integration_id` = :integrationId',
            ['integrationId' => Uuid::fromHexToBytes($integrationId)],
        );

        return is_string($agentId) ? $agentId : null;
    }

    /**
     * The shared agent runtime integration is the Pickware agent's, but until every agent has an integration of its own
     * it also calls for the agents still without one, which name themselves in an unauthenticated header. It never
     * stands for an agent that has an integration of its own, and without a named agent for none.
     */
    public function resolveAgentIdOfCaller(string $integrationId, ?string $claimedAgentId): ?string
    {
        if (!$this->isSharedAgentRuntimeIntegration($integrationId)) {
            return $this->findAgentIdOfIntegration($integrationId);
        }

        if ($claimedAgentId === null || !$this->isAgentWithoutOwnIntegration($claimedAgentId)) {
            return null;
        }

        return $claimedAgentId;
    }

    public function isSharedAgentRuntimeIntegration(string $integrationId): bool
    {
        return $integrationId === Uuid::fromBytesToHex(AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN);
    }

    /**
     * Such an agent, like the Pickware agent, calls with the shared agent runtime integration.
     */
    public function isAgentWithoutOwnIntegration(string $agentId): bool
    {
        return $this->connection->fetchOne(
            <<<'SQL'
                SELECT 1
                FROM `pickware_ai_agent`
                WHERE `id` = :agentId
                    AND (`integration_id` IS NULL OR `integration_id` = :sharedIntegrationId)
                SQL,
            [
                'agentId' => Uuid::fromHexToBytes($agentId),
                'sharedIntegrationId' => AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN,
            ],
        ) !== false;
    }

    /**
     * The agents that still call with the shared agent runtime integration although they should have their own: every
     * one but the Pickware agent, which is excluded by its id because it is linked to the shared integration only once
     * the agent runtime tenant was provisioned.
     *
     * @return list<string>
     */
    public function findAgentIdsWaitingForOwnIntegration(): array
    {
        /** @var list<string> $agentIds */
        $agentIds = $this->connection->fetchFirstColumn(
            'SELECT LOWER(HEX(`id`)) FROM `pickware_ai_agent` WHERE ' . self::WAITING_FOR_OWN_INTEGRATION_CONDITION . ' ORDER BY `id`',
            ['pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN],
        );

        return $agentIds;
    }

    public function isAgentWaitingForOwnIntegration(string $agentId): bool
    {
        return $this->connection->fetchOne(
            'SELECT 1 FROM `pickware_ai_agent` WHERE `id` = :agentId AND ' . self::WAITING_FOR_OWN_INTEGRATION_CONDITION,
            [
                'agentId' => Uuid::fromHexToBytes($agentId),
                'pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN,
            ],
        ) !== false;
    }

    public function isAnyAgentWaitingForOwnIntegration(): bool
    {
        return $this->connection->fetchOne(
            'SELECT 1 FROM `pickware_ai_agent` WHERE ' . self::WAITING_FOR_OWN_INTEGRATION_CONDITION . ' LIMIT 1',
            ['pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN],
        ) !== false;
    }
}
