<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityTranslationDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StorageAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\InsertCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PostWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;

class AuditLogEntityChangeCollector
{
    private const OPERATION_INSERT = 'insert';
    private const OPERATION_UPDATE = 'update';
    private const OPERATION_DELETE = 'delete';

    // Shopware's own bookkeeping of draft versions, which only reaches the shop through a logged merge.
    private const IGNORED_ENTITY_NAMES = [
        'version',
        'version_commit',
        'version_commit_data',
    ];

    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
    ) {}

    /**
     * @return list<array{entityName: string, entityId: ?string, primaryKey: array<string, string>, operation: string}>
     */
    public function collectEntityChanges(PostWriteValidationEvent $event): array
    {
        $isLiveContext = $event->getContext()->getVersionId() === Defaults::LIVE_VERSION;
        $entityChanges = [];
        foreach ($event->getCommands() as $command) {
            if (!$command->isValid() || in_array($command->getEntityName(), self::IGNORED_ENTITY_NAMES, true)) {
                continue;
            }
            $definition = $this->definitionInstanceRegistry->getByEntityName($command->getEntityName());
            if (!$isLiveContext && $this->belongsToDraftVersion($command, $definition)) {
                continue;
            }

            $primaryKey = $this->encodePrimaryKey($command, $definition);
            $key = $command->getEntityName() . Json::stringify($primaryKey);
            $operation = $this->getOperation($command);
            if (isset($entityChanges[$key]) && $operation === self::OPERATION_UPDATE) {
                continue;
            }

            $entityChanges[$key] = [
                'entityName' => $command->getEntityName(),
                'entityId' => $this->getEntityId($definition, $primaryKey, $command->getPrimaryKey()),
                'primaryKey' => $primaryKey,
                'operation' => $operation,
            ];
        }

        return array_values($entityChanges);
    }

    /**
     * A write in a draft version's context still changes the shop directly when it targets an entity without versions.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function belongsToDraftVersion(WriteCommand $command, EntityDefinition $definition): bool
    {
        if ($definition->isVersionAware()) {
            return true;
        }
        foreach ([...$command->getPrimaryKey(), ...$command->getPayload()] as $storageName => $value) {
            if (
                str_ends_with((string) $storageName, 'version_id')
                && $value !== null
                && $value !== Uuid::fromHexToBytes(Defaults::LIVE_VERSION)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return array<string, string>
     */
    private function encodePrimaryKey(WriteCommand $command, EntityDefinition $definition): array
    {
        $storagePrimaryKey = $command->getPrimaryKey();
        $primaryKey = [];
        foreach ($definition->getPrimaryKeys() as $field) {
            if ($field instanceof VersionField || $field instanceof ReferenceVersionField || !$field instanceof StorageAware) {
                continue;
            }
            $value = $storagePrimaryKey[$field->getStorageName()];
            $primaryKey[$field->getPropertyName()] = $field instanceof IdField || $field instanceof FkField ? Uuid::fromBytesToHex($value) : $value;
        }
        ksort($primaryKey);

        return $primaryKey;
    }

    private function getOperation(WriteCommand $command): string
    {
        return match (true) {
            $command instanceof InsertCommand => self::OPERATION_INSERT,
            $command instanceof DeleteCommand => self::OPERATION_DELETE,
            default => self::OPERATION_UPDATE,
        };
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string> $primaryKey
     * @param array<string, string> $storagePrimaryKey
     */
    private function getEntityId(EntityDefinition $definition, array $primaryKey, array $storagePrimaryKey): ?string
    {
        if (isset($primaryKey['id'])) {
            return $primaryKey['id'];
        }
        if (!$definition instanceof EntityTranslationDefinition) {
            return null;
        }

        return Uuid::fromBytesToHex($storagePrimaryKey[$definition->getParentDefinition()->getEntityName() . '_id']);
    }
}
