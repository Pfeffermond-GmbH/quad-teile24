<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Model;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\Integration\IntegrationEntity;

/**
 * @phpstan-type AgentPayload array{
 *     id?: string,
 *     label: Translation,
 *     active: bool,
 *     task: string,
 *     taskTemplateId: ?string,
 *     timezone: string,
 *     scheduleCron: ?string,
 *     eventTypes: ?list<string>,
 *     integrationId?: ?string,
 *     aclRoleId?: ?string,
 *     emailTriggerEnabled?: bool,
 *     emailAttachmentsEnabled?: bool,
 * }
 */
class AgentEntity extends Entity
{
    use EntityIdTrait;

    protected Translation $label;
    protected bool $active = true;
    protected string $task;
    protected ?string $taskTemplateId = null;
    protected string $timezone;
    protected ?string $scheduleCron = null;

    /**
     * Null for an agent written before agents could subscribe, which the getter answers as no subscription.
     *
     * @var list<string>|null
     */
    protected ?array $eventTypes = null;

    /** Null for an agent not yet given its own, which calls with the shared integration the Pickware agent links. */
    protected ?string $integrationId = null;

    protected ?IntegrationEntity $integration = null;
    protected ?string $aclRoleId = null;
    protected ?AclRoleEntity $aclRole = null;
    protected bool $emailTriggerEnabled = false;
    protected bool $emailAttachmentsEnabled = false;

    public function getLabel(): Translation
    {
        return $this->label;
    }

    public function setLabel(Translation $label): void
    {
        $this->label = $label;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getTask(): string
    {
        return $this->task;
    }

    public function setTask(string $task): void
    {
        $this->task = $task;
    }

    public function getTaskTemplateId(): ?string
    {
        return $this->taskTemplateId;
    }

    public function setTaskTemplateId(?string $taskTemplateId): void
    {
        $this->taskTemplateId = $taskTemplateId;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function setTimezone(string $timezone): void
    {
        $this->timezone = $timezone;
    }

    public function getScheduleCron(): ?string
    {
        return $this->scheduleCron;
    }

    public function setScheduleCron(?string $scheduleCron): void
    {
        $this->scheduleCron = $scheduleCron;
    }

    /**
     * @return list<string>
     */
    public function getEventTypes(): array
    {
        return $this->eventTypes ?? [];
    }

    /**
     * @param list<string> $eventTypes
     */
    public function setEventTypes(array $eventTypes): void
    {
        $this->eventTypes = $eventTypes;
    }

    public function isEmailTriggerEnabled(): bool
    {
        return $this->emailTriggerEnabled;
    }

    public function setEmailTriggerEnabled(bool $emailTriggerEnabled): void
    {
        $this->emailTriggerEnabled = $emailTriggerEnabled;
    }

    public function isEmailAttachmentsEnabled(): bool
    {
        return $this->emailAttachmentsEnabled;
    }

    public function setEmailAttachmentsEnabled(bool $emailAttachmentsEnabled): void
    {
        $this->emailAttachmentsEnabled = $emailAttachmentsEnabled;
    }

    public function getIntegrationId(): ?string
    {
        return $this->integrationId;
    }

    public function setIntegrationId(?string $integrationId): void
    {
        if ($this->integration?->getId() !== $integrationId) {
            $this->integration = null;
        }
        $this->integrationId = $integrationId;
    }

    public function getIntegration(): ?IntegrationEntity
    {
        if ($this->integrationId !== null && $this->integration === null) {
            throw new AssociationNotLoadedException('integration', $this);
        }

        return $this->integration;
    }

    public function setIntegration(?IntegrationEntity $integration): void
    {
        $this->integrationId = $integration?->getId();
        $this->integration = $integration;
    }

    public function getAclRoleId(): ?string
    {
        return $this->aclRoleId;
    }

    public function setAclRoleId(?string $aclRoleId): void
    {
        if ($this->aclRole?->getId() !== $aclRoleId) {
            $this->aclRole = null;
        }
        $this->aclRoleId = $aclRoleId;
    }

    public function getAclRole(): ?AclRoleEntity
    {
        if ($this->aclRoleId !== null && $this->aclRole === null) {
            throw new AssociationNotLoadedException('aclRole', $this);
        }

        return $this->aclRole;
    }

    public function setAclRole(?AclRoleEntity $aclRole): void
    {
        $this->aclRoleId = $aclRole?->getId();
        $this->aclRole = $aclRole;
    }
}
