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

use Closure;
use Doctrine\DBAL\Connection;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Uuid\Uuid;

// Writes with DBAL, not through the DAL, so the audit log triggers no entity write events of its own.
class AuditLogWriter
{
    private const ENTITY_CHANGE_INSERT_BATCH_SIZE = 500;

    public function __construct(
        private readonly Connection $connection,
    ) {}

    /**
     * @param Closure(): AuditLogEntryDraft $buildEntry
     */
    public function ensureEntryExists(string $entryId, Closure $buildEntry, string $createdAt): void
    {
        // A plain read takes no lock; the entry is missing only on the first write of a scope, or after a retried transaction rolled it back.
        $exists = $this->connection->fetchOne(
            'SELECT 1 FROM `pickware_audit_log_entry` WHERE `id` = :id',
            ['id' => Uuid::fromHexToBytes($entryId)],
        );
        if ($exists !== false) {
            return;
        }

        $entry = $buildEntry();
        $scope = $entry->getScope();
        $actor = $entry->getActor();
        $via = $entry->getVia();
        $this->connection->insert('pickware_audit_log_entry', [
            'id' => Uuid::fromHexToBytes($entryId),
            'type' => $scope->type,
            'action' => $scope->action,
            'actor_type' => $actor->getType(),
            'actor_id' => self::encodeId($actor->getId()),
            'actor_snapshot' => self::encodeJsonObject($entry->getActorSnapshot() ?? []),
            'via_type' => $via?->getType(),
            'via_id' => self::encodeId($via?->getId()),
            'via_snapshot' => $entry->getViaSnapshot() === null ? null : self::encodeJsonObject($entry->getViaSnapshot()),
            'context' => $scope->context === [] ? null : self::encodeJsonObject($scope->context),
            'trace_id' => $scope->traceId,
            'started_at' => $entry->getStartedAt(),
            'created_at' => $createdAt,
        ]);
    }

    public function finishEntry(string $entryId, string $finishedAt): void
    {
        $this->connection->update(
            'pickware_audit_log_entry',
            [
                'finished_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ],
            ['id' => Uuid::fromHexToBytes($entryId)],
        );
    }

    /**
     * @param list<array{entityName: string, entityId: ?string, primaryKey: array<string, string>, operation: string}> $entityChanges
     */
    public function insertEntityChanges(string $entryId, array $entityChanges, string $createdAt): void
    {
        foreach (array_chunk($entityChanges, self::ENTITY_CHANGE_INSERT_BATCH_SIZE) as $batch) {
            $placeholders = [];
            $parameters = [];
            foreach ($batch as $entityChange) {
                $placeholders[] = '(?, ?, ?, ?, ?, ?, ?)';
                array_push(
                    $parameters,
                    Uuid::randomBytes(),
                    Uuid::fromHexToBytes($entryId),
                    $entityChange['entityName'],
                    self::encodeId($entityChange['entityId']),
                    Json::stringify($entityChange['primaryKey']),
                    $entityChange['operation'],
                    $createdAt,
                );
            }

            $this->connection->executeStatement(
                sprintf(
                    <<<'SQL'
                        INSERT INTO `pickware_audit_log_entity_change`
                            (`id`, `entry_id`, `entity_name`, `entity_id`, `primary_key`, `operation`, `created_at`)
                        VALUES %s
                        SQL,
                    implode(', ', $placeholders),
                ),
                $parameters,
            );
        }
    }

    private static function encodeId(?string $id): ?string
    {
        return $id === null ? null : Uuid::fromHexToBytes($id);
    }

    /**
     * @param array<string, mixed> $value
     */
    private static function encodeJsonObject(array $value): string
    {
        // An object, so an empty map is stored as `{}` and not as `[]`.
        return Json::stringify((object) $value, JSON_PRESERVE_ZERO_FRACTION);
    }
}
