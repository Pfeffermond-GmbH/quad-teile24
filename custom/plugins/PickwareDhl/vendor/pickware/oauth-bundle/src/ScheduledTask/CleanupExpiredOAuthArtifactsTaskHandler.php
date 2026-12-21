<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ScheduledTask;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: CleanupExpiredOAuthArtifactsTask::class)]
class CleanupExpiredOAuthArtifactsTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly Connection $connection,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $this->connection->executeStatement(
            'DELETE FROM `pickware_oauth_authorization_code` WHERE `expires_at` < UTC_TIMESTAMP(3) - INTERVAL 24 HOUR',
        );
        $this->connection->executeStatement(
            'DELETE FROM `pickware_oauth_authorization_code` WHERE `revoked_at` < UTC_TIMESTAMP(3) - INTERVAL 24 HOUR',
        );
        $this->connection->executeStatement(
            'DELETE FROM `pickware_oauth_refresh_token`
                WHERE `revoked_at` IS NULL
                  AND `expires_at` < UTC_TIMESTAMP(3)',
        );
        $this->connection->executeStatement(
            'DELETE FROM `pickware_oauth_refresh_token`
                WHERE `revoked_at` IS NOT NULL
                  AND `expires_at` < UTC_TIMESTAMP(3)',
        );
        $this->connection->executeStatement(
            'DELETE FROM `pickware_oauth_client_assertion_jti` WHERE `expires_at` < UTC_TIMESTAMP(3)',
        );
    }
}
