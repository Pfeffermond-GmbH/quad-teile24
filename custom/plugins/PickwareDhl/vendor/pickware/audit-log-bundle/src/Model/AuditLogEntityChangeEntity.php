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

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class AuditLogEntityChangeEntity extends Entity
{
    use EntityIdTrait;

    protected string $entryId;
    protected string $entityName;
    protected ?string $entityId = null;

    /**
     * @var array<mixed>
     */
    protected array $primaryKey;

    protected string $operation;
    protected ?AuditLogEntryEntity $entry = null;

    public function getEntryId(): string
    {
        return $this->entryId;
    }

    public function getEntityName(): string
    {
        return $this->entityName;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    /**
     * @return array<mixed>
     */
    public function getPrimaryKey(): array
    {
        return $this->primaryKey;
    }

    public function getOperation(): string
    {
        return $this->operation;
    }

    public function getEntry(): AuditLogEntryEntity
    {
        if (!$this->entry) {
            throw new AssociationNotLoadedException('entry', $this);
        }

        return $this->entry;
    }
}
