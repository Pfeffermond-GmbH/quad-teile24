<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\EntityDeletionProtection;

use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * All entities that are deleted by the same write operation. A deletion protector that queries the database sees these
 * entities as still existing, although they are deleted in the same transaction.
 */
#[Exclude]
class DeletionBatch
{
    /**
     * @param array<string, list<string>> $deletedIdsByEntityName
     */
    private function __construct(private readonly array $deletedIdsByEntityName) {}

    /**
     * @param DeleteCommand[] $deleteCommands
     */
    public static function fromDeleteCommands(array $deleteCommands): self
    {
        $deletedIdsByEntityName = [];
        foreach ($deleteCommands as $deleteCommand) {
            $primaryKey = $deleteCommand->getPrimaryKey();
            if (!isset($primaryKey['id'])) {
                continue;
            }

            $deletedIdsByEntityName[$deleteCommand->getEntityName()][] = Uuid::fromBytesToHex($primaryKey['id']);
        }

        return new self(array_map('array_values', array_map('array_unique', $deletedIdsByEntityName)));
    }

    /**
     * @return list<string>
     */
    public function getDeletedIds(string $entityName): array
    {
        return $this->deletedIdsByEntityName[$entityName] ?? [];
    }
}
