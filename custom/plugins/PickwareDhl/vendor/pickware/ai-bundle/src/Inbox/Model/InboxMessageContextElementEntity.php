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
 * @phpstan-type InboxMessageContextElementPayload array{
 *     id?: string,
 *     messageId?: string,
 *     position: int,
 *     type: string,
 *     label?: Translation|null,
 *     payload: array<string, mixed>,
 * }
 */
class InboxMessageContextElementEntity extends Entity
{
    use EntityIdTrait;

    protected string $messageId;
    protected ?InboxMessageEntity $message = null;
    protected int $position;
    protected string $type;
    protected ?Translation $label = null;

    /**
     * @var array<string, mixed>
     */
    protected array $payload;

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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getLabel(): ?Translation
    {
        return $this->label;
    }

    public function setLabel(?Translation $label): void
    {
        $this->label = $label;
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
}
