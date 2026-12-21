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

use Pickware\AiBundle\Agent\AgentRuntimeCredentials;
use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class AgentRuntimeRegistration
{
    public function __construct(
        public readonly string $agentId,
        public readonly Translation $label,
        public readonly string $task,
        public readonly string $timezone,
        // Carried so the runtime stops running an agent the shop switched off. Without it the shop
        // refuses a trigger while the agent's own schedule keeps firing.
        public readonly bool $active,
        // Every agent is run on demand; a schedule and an email address are the optional triggers it may carry.
        public readonly ?string $scheduleCron,
        public readonly bool $emailTriggerEnabled,
        public readonly bool $emailAttachmentsEnabled,
        // Fixed when the agent is created; the runtime starts the agent's operating profile from this template.
        public readonly ?string $taskTemplateId,
        // Only set when the agent's integration was just issued: Shopware keeps the secret hashed, so it is sent once.
        public readonly ?AgentRuntimeCredentials $integrationCredentials,
    ) {}

    public function withIntegrationCredentials(AgentRuntimeCredentials $integrationCredentials): self
    {
        return new self(
            $this->agentId,
            $this->label,
            $this->task,
            $this->timezone,
            $this->active,
            $this->scheduleCron,
            $this->emailTriggerEnabled,
            $this->emailAttachmentsEnabled,
            $this->taskTemplateId,
            $integrationCredentials,
        );
    }
}
