<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Model;

use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateEntity;
use Shopware\Core\System\User\UserEntity;

/**
 * @phpstan-import-type InboxMessageActionPayload from InboxMessageActionEntity
 * @phpstan-import-type InboxMessageStepPayload from InboxMessageStepEntity
 * @phpstan-import-type InboxMessageContextElementPayload from InboxMessageContextElementEntity
 *
 * @phpstan-type InboxMessagePayload array{
 *     id?: string,
 *     number: string,
 *     type: InboxMessageType,
 *     subject: Translation,
 *     summary?: Translation|null,
 *     body: string,
 *     actionsDescription?: Translation|null,
 *     agentId?: string|null,
 *     agentSnapshot: InboxMessageAgentSnapshot,
 *     runId?: string|null,
 *     chatSessionId?: string|null,
 *     stateId: string,
 *     assignedUserId?: string|null,
 *     actions?: list<InboxMessageActionPayload>,
 *     steps?: list<InboxMessageStepPayload>,
 *     contextElements?: list<InboxMessageContextElementPayload>,
 * }
 */
class InboxMessageEntity extends Entity
{
    use EntityIdTrait;

    protected string $number;
    protected InboxMessageType $type;
    protected Translation $subject;
    protected ?Translation $summary = null;
    protected string $body;
    protected ?Translation $actionsDescription = null;
    protected ?string $agentId = null;
    protected ?AgentEntity $agent = null;
    protected InboxMessageAgentSnapshot $agentSnapshot;
    protected ?string $runId = null;
    protected ?string $chatSessionId = null;
    protected string $stateId;
    protected ?StateMachineStateEntity $state = null;
    protected ?string $assignedUserId = null;
    protected ?UserEntity $assignedUser = null;
    protected ?InboxMessageActionCollection $actions = null;
    protected ?InboxMessageStepCollection $steps = null;
    protected ?InboxMessageContextElementCollection $contextElements = null;

    public function getNumber(): string
    {
        return $this->number;
    }

    public function setNumber(string $number): void
    {
        $this->number = $number;
    }

    public function getType(): InboxMessageType
    {
        return $this->type;
    }

    public function setType(InboxMessageType $type): void
    {
        $this->type = $type;
    }

    public function getSubject(): Translation
    {
        return $this->subject;
    }

    public function setSubject(Translation $subject): void
    {
        $this->subject = $subject;
    }

    public function getSummary(): ?Translation
    {
        return $this->summary;
    }

    public function setSummary(?Translation $summary): void
    {
        $this->summary = $summary;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }

    public function getActionsDescription(): ?Translation
    {
        return $this->actionsDescription;
    }

    public function setActionsDescription(?Translation $actionsDescription): void
    {
        $this->actionsDescription = $actionsDescription;
    }

    public function getAgentId(): ?string
    {
        return $this->agentId;
    }

    public function setAgentId(?string $agentId): void
    {
        if ($this->agent?->getId() !== $agentId) {
            $this->agent = null;
        }
        $this->agentId = $agentId;
    }

    public function getAgent(): ?AgentEntity
    {
        if ($this->agentId && !$this->agent) {
            throw new AssociationNotLoadedException('agent', $this);
        }

        return $this->agent;
    }

    public function setAgent(?AgentEntity $agent): void
    {
        $this->agentId = $agent?->getId();
        $this->agent = $agent;
    }

    public function getAgentSnapshot(): InboxMessageAgentSnapshot
    {
        return $this->agentSnapshot;
    }

    public function setAgentSnapshot(InboxMessageAgentSnapshot $agentSnapshot): void
    {
        $this->agentSnapshot = $agentSnapshot;
    }

    public function getRunId(): ?string
    {
        return $this->runId;
    }

    public function setRunId(?string $runId): void
    {
        $this->runId = $runId;
    }

    public function getChatSessionId(): ?string
    {
        return $this->chatSessionId;
    }

    public function setChatSessionId(?string $chatSessionId): void
    {
        $this->chatSessionId = $chatSessionId;
    }

    public function getStateId(): string
    {
        return $this->stateId;
    }

    public function setStateId(string $stateId): void
    {
        if ($this->state?->getId() !== $stateId) {
            $this->state = null;
        }
        $this->stateId = $stateId;
    }

    public function getState(): StateMachineStateEntity
    {
        if (!$this->state) {
            throw new AssociationNotLoadedException('state', $this);
        }

        return $this->state;
    }

    public function setState(StateMachineStateEntity $state): void
    {
        $this->stateId = $state->getId();
        $this->state = $state;
    }

    public function getAssignedUserId(): ?string
    {
        return $this->assignedUserId;
    }

    public function setAssignedUserId(?string $assignedUserId): void
    {
        if ($this->assignedUser?->getId() !== $assignedUserId) {
            $this->assignedUser = null;
        }
        $this->assignedUserId = $assignedUserId;
    }

    public function getAssignedUser(): ?UserEntity
    {
        if (!$this->assignedUser && $this->assignedUserId) {
            throw new AssociationNotLoadedException('assignedUser', $this);
        }

        return $this->assignedUser;
    }

    public function setAssignedUser(?UserEntity $assignedUser): void
    {
        $this->assignedUserId = $assignedUser?->getId();
        $this->assignedUser = $assignedUser;
    }

    public function getActions(): InboxMessageActionCollection
    {
        if (!$this->actions) {
            throw new AssociationNotLoadedException('actions', $this);
        }

        return $this->actions;
    }

    public function setActions(InboxMessageActionCollection $actions): void
    {
        $this->actions = $actions;
    }

    public function getSteps(): InboxMessageStepCollection
    {
        if (!$this->steps) {
            throw new AssociationNotLoadedException('steps', $this);
        }

        return $this->steps;
    }

    public function setSteps(InboxMessageStepCollection $steps): void
    {
        $this->steps = $steps;
    }

    public function getContextElements(): InboxMessageContextElementCollection
    {
        if (!$this->contextElements) {
            throw new AssociationNotLoadedException('contextElements', $this);
        }

        return $this->contextElements;
    }

    public function setContextElements(InboxMessageContextElementCollection $contextElements): void
    {
        $this->contextElements = $contextElements;
    }
}
