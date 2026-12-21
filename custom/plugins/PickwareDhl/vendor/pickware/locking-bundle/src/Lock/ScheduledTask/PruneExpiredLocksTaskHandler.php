<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\LockingBundle\Lock\ScheduledTask;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\LockingBundle\Lock\LockFactoryFactory;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Releasing a lock deletes its row, so what is left to prune are the rows of holders that died without releasing.
 */
#[AsMessageHandler(handles: PruneExpiredLocksTask::class)]
class PruneExpiredLocksTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly Connection $connection,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
        #[Autowire('%pickware_locking.prune_expired_locks.batch_size%')]
        private readonly int $batchSize,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        // A fixed cutoff bounds the loop to the locks that had expired when it started. The lock store stamps
        // expirations with the database clock, so the cutoff comes from there too.
        $cutoff = (int) $this->connection->fetchOne('SELECT UNIX_TIMESTAMP()');
        $lastExpiration = 0;
        $lastKeyId = '';

        do {
            // Forward cursor along `pickware_locking_lock.idx.key_expiration`, whose entries InnoDB extends with the
            // primary key, so every batch is one range scan that resumes where the previous batch stopped.
            $expiredLocks = $this->connection->fetchAllAssociative(
                sprintf(
                    'SELECT `key_expiration`, `key_id`
                    FROM `%s`
                    WHERE `key_expiration` <= :cutoff
                        AND (`key_expiration`, `key_id`) > (:lastExpiration, :lastKeyId)
                    ORDER BY `key_expiration`, `key_id`
                    LIMIT %d',
                    LockFactoryFactory::TABLE_NAME,
                    $this->batchSize,
                ),
                [
                    'cutoff' => $cutoff,
                    'lastExpiration' => $lastExpiration,
                    'lastKeyId' => $lastKeyId,
                ],
            );
            if ($expiredLocks === []) {
                return;
            }

            $lastExpiredLock = $expiredLocks[array_key_last($expiredLocks)];
            $lastExpiration = (int) $lastExpiredLock['key_expiration'];
            $lastKeyId = (string) $lastExpiredLock['key_id'];

            // An expired row may be taken over by a new lock holder between the two statements, so the delete repeats
            // the expiration check that the take-over updates away.
            $this->connection->executeStatement(
                sprintf(
                    'DELETE FROM `%s` WHERE `key_id` IN (:keyIds) AND `key_expiration` <= :cutoff',
                    LockFactoryFactory::TABLE_NAME,
                ),
                [
                    'keyIds' => array_column($expiredLocks, 'key_id'),
                    'cutoff' => $cutoff,
                ],
                ['keyIds' => ArrayParameterType::STRING],
            );
        } while (count($expiredLocks) === $this->batchSize);
    }
}
