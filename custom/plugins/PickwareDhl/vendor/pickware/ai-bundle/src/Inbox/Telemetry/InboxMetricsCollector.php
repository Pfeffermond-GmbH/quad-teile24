<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Telemetry;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Inbox\InboxMessageStateMachine;
use Pickware\UsageTelemetryContracts\ReportPeriod;
use Pickware\UsageTelemetryContracts\TelemetryCollectorInterface;
use Pickware\UsageTelemetryContracts\TelemetryEvent;
use Shopware\Core\Framework\Context;

class InboxMetricsCollector implements TelemetryCollectorInterface
{
    public const EVENT_NAME = 'shop_metrics_ai_inbox';
    public const SCHEMA_VERSION = 1;

    public function __construct(private readonly Connection $connection) {}

    public function collect(ReportPeriod $period, Context $context): array
    {
        // Bounded by the messages agents sent, a full scan of which is cheap once per reported day.
        $messageCounts = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    LOWER(HEX(`message`.`agent_id`)) AS `agentId`,
                    `state`.`technical_name` AS `state`,
                    COUNT(*) AS `messages`
                FROM `pickware_ai_inbox_message` AS `message`
                INNER JOIN `state_machine_state` AS `state` ON `state`.`id` = `message`.`state_id`
                GROUP BY `message`.`agent_id`, `state`.`technical_name`
                SQL,
        );

        $measuresByAgentId = [];
        foreach ($messageCounts as $messageCount) {
            $agentId = $messageCount['agentId'] ?? '';
            $measuresByAgentId[$agentId] ??= [
                'messages_' . InboxMessageStateMachine::STATE_OPEN => 0,
                'messages_' . InboxMessageStateMachine::STATE_IN_PROGRESS => 0,
                'messages_' . InboxMessageStateMachine::STATE_DONE => 0,
            ];
            $measuresByAgentId[$agentId]['messages_' . $messageCount['state']] = (int) $messageCount['messages'];
        }

        $events = [];
        foreach ($measuresByAgentId as $agentId => $measures) {
            $events[] = new TelemetryEvent(
                self::EVENT_NAME,
                self::SCHEMA_VERSION,
                // Messages of a deleted agent are kept without an agent.
                dimensions: $agentId === '' ? [] : ['agent_id' => $agentId],
                measures: $measures,
            );
        }

        return $events;
    }
}
