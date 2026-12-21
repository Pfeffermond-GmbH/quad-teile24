<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Migration;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;

class Migration1797265229MoveFlowBuilderSubscriptionToFlowActions extends MigrationStep
{
    private const FLOW_BUILDER_EVENT_TYPE = 'flow_builder.agent_triggered';
    private const FLOW_ACTION_NAME = 'action.trigger.pickware.ai.agent';

    public function getCreationTimestamp(): int
    {
        return 1797265229;
    }

    /**
     * The Flow Builder action now names the one agent it starts, so the event is no longer subscribable, and an agent
     * still subscribed to it could not be saved again.
     */
    public function update(Connection $connection): void
    {
        /** @var list<array{id: string, event_types: string, active: string}> $agents */
        $agents = $connection->fetchAllAssociative(
            <<<SQL
                SELECT `id`, `event_types`, `active`
                FROM `pickware_ai_agent`
                WHERE
                    JSON_CONTAINS(`event_types`, :eventType)
                    AND `id` != :pickwareAgentId
                SQL,
            [
                'eventType' => Json::stringify(self::FLOW_BUILDER_EVENT_TYPE),
                'pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN,
            ],
        );

        // With one active subscriber, every action without an agent started exactly that agent, so naming it keeps the
        // flows doing what they did. With several, the merchant decides which agent each action starts.
        $activeAgents = array_values(array_filter($agents, fn(array $agent) => (bool) $agent['active']));
        if (count($activeAgents) === 1) {
            // An action saved without config holds `[]` or NULL, and one saved with instructions holds no `agentId`.
            $linkedSequenceCount = $connection->executeStatement(
                <<<SQL
                    UPDATE `flow_sequence`
                    SET `config` = JSON_SET(
                        IF(JSON_TYPE(`config`) = 'OBJECT', `config`, JSON_OBJECT()),
                        '$.agentId',
                        :agentId
                    )
                    WHERE
                        `action_name` = :actionName
                        AND (
                            JSON_TYPE(`config`) IS NULL
                            OR JSON_TYPE(`config`) != 'OBJECT'
                            OR COALESCE(JSON_TYPE(JSON_EXTRACT(`config`, '$.agentId')), 'NULL') = 'NULL'
                        )
                    SQL,
                [
                    'agentId' => Uuid::fromBytesToHex($activeAgents[0]['id']),
                    'actionName' => self::FLOW_ACTION_NAME,
                ],
            );
            if ($linkedSequenceCount > 0) {
                // Flows run from their compiled payload, which the indexer rebuilds from the sequences.
                $this->registerIndexer($connection, 'flow.indexer');
            }
        }

        foreach ($agents as $agent) {
            /** @var list<string> $eventTypes */
            $eventTypes = Json::decodeToArray($agent['event_types']);
            $connection->executeStatement(
                <<<SQL
                    UPDATE `pickware_ai_agent`
                    SET `event_types` = :eventTypes
                    WHERE `id` = :id
                    SQL,
                [
                    'id' => $agent['id'],
                    'eventTypes' => Json::stringify(array_values(array_diff($eventTypes, [self::FLOW_BUILDER_EVENT_TYPE]))),
                ],
            );
        }
    }

    public function updateDestructive(Connection $connection): void {}
}
