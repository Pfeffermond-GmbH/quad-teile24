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
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Deletes auto-registered OAuth clients that nobody ever authorized.
 *
 * A client is considered "unused" when no refresh token has ever been issued for it — i.e. no
 * user completed the consent flow. The 24-hour grace period gives a real user enough time to
 * walk through the consent screen on a freshly registered client before the janitor sweeps the
 * row away. Operator-created clients are deliberately excluded (`registration_type = operator`)
 * because they reflect an explicit human intent to keep the row even if it is currently unused.
 */
#[AsMessageHandler(handles: CleanupUnusedDynamicClientsTask::class)]
class CleanupUnusedDynamicClientsTaskHandler extends ScheduledTaskHandler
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
        // The refresh-token table is the durable record of "this client has ever been authorized
        // by a user". Authorization codes alone don't count — an in-flight or abandoned consent
        // flow can leave a code behind without the user ever completing the grant.
        $this->connection->executeStatement(
            'DELETE c FROM `pickware_oauth_client` c
             LEFT JOIN `pickware_oauth_refresh_token` rt
                 ON rt.`pickware_oauth_client_id` = c.`id`
             WHERE c.`registration_type` IN (:dcrRegistrationType, :cimdRegistrationType)
               AND c.`created_at` < UTC_TIMESTAMP(3) - INTERVAL 24 HOUR
               AND rt.`id` IS NULL',
            [
                'dcrRegistrationType' => ClientRegistrationType::DynamicClientRegistration->value,
                'cimdRegistrationType' => ClientRegistrationType::ClientIdMetadataDocument->value,
            ],
        );
    }
}
