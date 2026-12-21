<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Runtime;

use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileChange;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecision;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class AgentRuntimeOperatingProfileDecision
{
    public function __construct(
        private string $agentId,
        private AgentOperatingProfileChange $change,
        // The draft the person saw, so the runtime never applies one they did not.
        private int $draftRevision,
        private AgentOperatingProfileDecision $decision,
        private string $userId,
    ) {}

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getChange(): AgentOperatingProfileChange
    {
        return $this->change;
    }

    public function getDraftRevision(): int
    {
        return $this->draftRevision;
    }

    public function getDecision(): AgentOperatingProfileDecision
    {
        return $this->decision;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }
}
