<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent\Message;

use DateTimeImmutable;
use Pickware\AiBundle\AgentEvent\AgentEvent;
use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

class PublishAgentEventMessage implements AsyncMessageInterface
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        private readonly string $agentId,
        private readonly string $eventType,
        private readonly string $eventId,
        private readonly DateTimeImmutable $occurredAt,
        private readonly array $payload,
    ) {}

    // One message per recipient, so a failing delivery retries and dead-letters alone.
    public static function fromAgentEvent(AgentEvent $agentEvent, string $agentId): self
    {
        return new self(
            agentId: $agentId,
            eventType: $agentEvent->getEventType(),
            eventId: $agentEvent->getEventId(),
            occurredAt: $agentEvent->getOccurredAt(),
            payload: $agentEvent->getPayload(),
        );
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getOccurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }
}
