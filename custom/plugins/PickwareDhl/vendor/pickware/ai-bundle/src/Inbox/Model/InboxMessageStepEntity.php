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

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

/**
 * @phpstan-type InboxMessageStepPayload array{
 *     id?: string,
 *     messageId?: string,
 *     position: int,
 *     label: Translation,
 *     description?: string|null,
 *     confidenceScore?: int|null,
 * }
 */
class InboxMessageStepEntity extends Entity
{
    use EntityIdTrait;

    protected string $messageId;
    protected ?InboxMessageEntity $message = null;
    protected int $position;
    protected Translation $label;
    protected ?string $description = null;
    protected ?int $confidenceScore = null;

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

    public function getLabel(): Translation
    {
        return $this->label;
    }

    public function setLabel(Translation $label): void
    {
        $this->label = $label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getConfidenceScore(): ?int
    {
        return $this->confidenceScore;
    }

    public function setConfidenceScore(?int $confidenceScore): void
    {
        $this->confidenceScore = $confidenceScore;
    }
}
