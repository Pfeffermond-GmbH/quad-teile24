<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Retention;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: DeleteExpiredAuditLogEntriesTask::class)]
class DeleteExpiredAuditLogEntriesTaskHandler extends ScheduledTaskHandler
{
    public const RETENTION_PERIOD = 'P90D';
    private const ENTRY_BATCH_SIZE = 200;

    // A single bulk write can leave thousands of entity changes on one entry, too many for one cascading delete.
    private const ENTITY_CHANGE_BATCH_SIZE = 5000;

    public function __construct(
        private readonly Connection $connection,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $cutoff = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->sub(new DateInterval(self::RETENTION_PERIOD))
            ->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        $lastCreatedAt = '1970-01-01 00:00:00.000';
        $lastId = '';

        do {
            // Forward cursor along `pickware_audit_log_entry.idx.created_at`, so every batch resumes where the last one stopped.
            $expiredEntries = $this->connection->fetchAllAssociative(
                sprintf(
                    <<<'SQL'
                        SELECT `created_at`, `id`
                        FROM `pickware_audit_log_entry`
                        WHERE `created_at` < :cutoff
                            AND (`created_at`, `id`) > (:lastCreatedAt, :lastId)
                        ORDER BY `created_at`, `id`
                        LIMIT %d
                        SQL,
                    self::ENTRY_BATCH_SIZE,
                ),
                [
                    'cutoff' => $cutoff,
                    'lastCreatedAt' => $lastCreatedAt,
                    'lastId' => $lastId,
                ],
            );
            if ($expiredEntries === []) {
                return;
            }

            $lastExpiredEntry = $expiredEntries[array_key_last($expiredEntries)];
            $lastCreatedAt = (string) $lastExpiredEntry['created_at'];
            $lastId = (string) $lastExpiredEntry['id'];

            $entryIds = array_column($expiredEntries, 'id');
            do {
                $deletedEntityChangeCount = $this->connection->executeStatement(
                    sprintf(
                        'DELETE FROM `pickware_audit_log_entity_change` WHERE `entry_id` IN (:entryIds) LIMIT %d',
                        self::ENTITY_CHANGE_BATCH_SIZE,
                    ),
                    ['entryIds' => $entryIds],
                    ['entryIds' => ArrayParameterType::BINARY],
                );
            } while ($deletedEntityChangeCount === self::ENTITY_CHANGE_BATCH_SIZE);
            $this->connection->executeStatement(
                'DELETE FROM `pickware_audit_log_entry` WHERE `id` IN (:entryIds)',
                ['entryIds' => $entryIds],
                ['entryIds' => ArrayParameterType::BINARY],
            );
        } while (count($expiredEntries) === self::ENTRY_BATCH_SIZE);
    }
}
