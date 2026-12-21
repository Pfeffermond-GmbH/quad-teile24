<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Diagnostics\ScheduledTask;

use DateTime;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: RemoveOldGraphQLRequestDiagnosticLogsTask::class)]
final class RemoveOldGraphQLRequestDiagnosticLogsTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire('%pickware_graphql_api.scheduled_task.remove_old_request_diagnostic_logs_after_days%')]
        private readonly int $deleteEntriesOlderThanDays,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $time = new DateTime();
        $time->modify(sprintf('-%s day', $this->deleteEntriesOlderThanDays));

        do {
            $result = $this->connection->executeStatement(
                'DELETE FROM `pickware_graphql_request_diagnostic_log`
                    WHERE `created_at` <= :timestamp LIMIT 1000',
                ['timestamp' => $time->format(Defaults::STORAGE_DATE_TIME_FORMAT)],
            );
        } while ($result > 0);

        $this->connection->executeStatement(
            'DELETE FROM `pickware_graphql_request_daily_count` WHERE `day` < :day',
            ['day' => $time->format('Y-m-d')],
        );
    }
}
