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

use DateTimeInterface;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

/**
 * @phpstan-type InboxMessageActionPayload array{
 *     id?: string,
 *     messageId?: string,
 *     position: int,
 *     technicalName: string,
 *     label: Translation,
 *     targetAgentId?: string|null,
 *     payload: array<string, mixed>,
 *     performedAt?: ?DateTimeInterface,
 *     performedByUserId?: ?string,
 * }
 */
class InboxMessageActionEntity extends Entity
{
    use EntityIdTrait;

    protected string $messageId;
    protected ?InboxMessageEntity $message = null;
    protected int $position;
    protected string $technicalName;
    protected Translation $label;
    protected ?string $targetAgentId = null;
    protected ?AgentEntity $targetAgent = null;

    /**
     * @var array<string, mixed>
     */
    protected array $payload;

    protected ?DateTimeInterface $performedAt = null;
    protected ?string $performedByUserId = null;

    public function getMessageId(): string
    {
        return $this->messageId;
    }

    public function setMessageId(string $messageId): void
    {
        if ($this->message?->getId() !== $messageId) {
            $this->message = null;
        }
        $this->messageId = $messageId;
    }

    public function getMessage(): InboxMessageEntity
    {
        if (!$this->message) {
            throw new AssociationNotLoadedException('message', $this);
        }

        return $this->message;
    }

    public function setMessage(InboxMessageEntity $message): void
    {
        $this->messageId = $message->getId();
        $this->message = $message;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
    }

    public function getLabel(): Translation
    {
        return $this->label;
    }

    public function setLabel(Translation $label): void
    {
        $this->label = $label;
    }

    public function getTargetAgentId(): ?string
    {
        return $this->targetAgentId;
    }

    public function setTargetAgentId(?string $targetAgentId): void
    {
        if ($this->targetAgent?->getId() !== $targetAgentId) {
            $this->targetAgent = null;
        }
        $this->targetAgentId = $targetAgentId;
    }

    public function getTargetAgent(): ?AgentEntity
    {
        if ($this->targetAgentId && !$this->targetAgent) {
            throw new AssociationNotLoadedException('targetAgent', $this);
        }

        return $this->targetAgent;
    }

    public function setTargetAgent(?AgentEntity $targetAgent): void
    {
        $this->targetAgentId = $targetAgent?->getId();
        $this->targetAgent = $targetAgent;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function setPayload(array $payload): void
    {
        $this->payload = $payload;
    }

    public function getPerformedAt(): ?DateTimeInterface
    {
        return $this->performedAt;
    }

    public function setPerformedAt(?DateTimeInterface $performedAt): void
    {
        $this->performedAt = $performedAt;
    }

    public function getPerformedByUserId(): ?string
    {
        return $this->performedByUserId;
    }

    public function setPerformedByUserId(?string $performedByUserId): void
    {
        $this->performedByUserId = $performedByUserId;
    }
}
