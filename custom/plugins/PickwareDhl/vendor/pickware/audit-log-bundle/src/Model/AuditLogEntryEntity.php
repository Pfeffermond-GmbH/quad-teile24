<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class AuditLogEntryEntity extends Entity
{
    use EntityIdTrait;

    protected string $type;
    protected ?string $action = null;
    protected string $actorType;
    protected ?string $actorId = null;

    /**
     * @var array<mixed>
     */
    protected array $actorSnapshot;

    protected ?string $viaType = null;
    protected ?string $viaId = null;

    /**
     * @var array<mixed>|null
     */
    protected ?array $viaSnapshot = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $context = null;

    protected ?string $traceId = null;
    protected DateTimeInterface $startedAt;
    protected ?DateTimeInterface $finishedAt = null;
    protected ?AuditLogEntityChangeCollection $entityChanges = null;

    public function getType(): string
    {
        return $this->type;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function getActorType(): string
    {
        return $this->actorType;
    }

    public function getActorId(): ?string
    {
        return $this->actorId;
    }

    /**
     * @return array<mixed>
     */
    public function getActorSnapshot(): array
    {
        return $this->actorSnapshot;
    }

    public function getViaType(): ?string
    {
        return $this->viaType;
    }

    public function getViaId(): ?string
    {
        return $this->viaId;
    }

    /**
     * @return array<mixed>|null
     */
    public function getViaSnapshot(): ?array
    {
        return $this->viaSnapshot;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    public function getStartedAt(): DateTimeInterface
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?DateTimeInterface
    {
        return $this->finishedAt;
    }

    public function getEntityChanges(): AuditLogEntityChangeCollection
    {
        if (!$this->entityChanges) {
            throw new AssociationNotLoadedException('entityChanges', $this);
        }

        return $this->entityChanges;
    }
}
