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

use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class AgentConfiguration
{
    /**
     * @param list<string> $eventTypes
     * @param string|null $taskTemplateId The task template a new agent is created from; an existing agent keeps its own
     * @param string|null $timezone Null keeps the timezone of an existing agent and gives a new one the timezone of the user creating it
     */
    public function __construct(
        public readonly string $agentId,
        public readonly Translation $label,
        public readonly string $task,
        public readonly ?string $cronExpression,
        public readonly array $eventTypes,
        // Null keeps the email trigger an existing agent stores, for drafts from chats that cannot set it.
        public readonly ?bool $emailTriggerEnabled = null,
        public readonly ?string $taskTemplateId = null,
        private readonly ?string $timezone = null,
        // Null keeps the attachment setting an existing agent stores, for drafts from chats that cannot set it.
        public readonly ?bool $emailAttachmentsEnabled = null,
    ) {}

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    /**
     * @param array{
     *     agentId: string,
     *     label: array{de: string, en: string},
     *     task: string,
     *     schedule: array{cron: string}|null,
     *     events: list<string>,
     *     emailTrigger?: bool,
     *     emailAttachments?: bool,
     *     taskTemplateId: string|null,
     *     timezone?: string|null,
     * } $agent
     */
    public static function fromArray(array $agent): self
    {
        return new self(
            agentId: $agent['agentId'],
            label: new Translation($agent['label']['de'], $agent['label']['en']),
            task: $agent['task'],
            cronExpression: $agent['schedule']['cron'] ?? null,
            eventTypes: array_values($agent['events']),
            emailTriggerEnabled: $agent['emailTrigger'] ?? null,
            taskTemplateId: $agent['taskTemplateId'],
            timezone: $agent['timezone'] ?? null,
            emailAttachmentsEnabled: $agent['emailAttachments'] ?? null,
        );
    }

    public function withEmailAttachmentsEnabled(bool $emailAttachmentsEnabled): self
    {
        return new self(
            agentId: $this->agentId,
            label: $this->label,
            task: $this->task,
            cronExpression: $this->cronExpression,
            eventTypes: $this->eventTypes,
            emailTriggerEnabled: $this->emailTriggerEnabled,
            taskTemplateId: $this->taskTemplateId,
            timezone: $this->timezone,
            emailAttachmentsEnabled: $emailAttachmentsEnabled,
        );
    }

    public static function fromStoredAgent(AgentEntity $agent): self
    {
        return new self(
            agentId: $agent->getId(),
            label: $agent->getLabel(),
            task: $agent->getTask(),
            cronExpression: $agent->getScheduleCron(),
            eventTypes: $agent->getEventTypes(),
            emailTriggerEnabled: $agent->isEmailTriggerEnabled(),
            taskTemplateId: $agent->getTaskTemplateId(),
            timezone: $agent->getTimezone(),
            emailAttachmentsEnabled: $agent->isEmailAttachmentsEnabled(),
        );
    }
}
