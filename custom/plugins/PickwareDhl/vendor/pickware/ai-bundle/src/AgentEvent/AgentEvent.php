<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent;

use DateTimeImmutable;

class AgentEvent
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        private readonly string $eventType,
        private readonly string $eventId,
        private readonly DateTimeImmutable $occurredAt,
        private readonly array $payload,
    ) {}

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
