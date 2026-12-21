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

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class AgentWriteResult implements JsonSerializable
{
    public function __construct(
        private string $agentId,
        private AgentWriteStatus $status,
        private string $timezone,
        private bool $active,
    ) {}

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getStatus(): AgentWriteStatus
    {
        return $this->status;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @return array{agentId: string, status: string, active: bool, timezone: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'agentId' => $this->agentId,
            'status' => $this->status->value,
            'active' => $this->active,
            'timezone' => $this->timezone,
        ];
    }
}
