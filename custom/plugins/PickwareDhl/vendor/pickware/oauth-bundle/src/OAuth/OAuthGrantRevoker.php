<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\DalBundle\RetryableTransaction;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Shopware\Core\Framework\Uuid\Uuid;

class OAuthGrantRevoker
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RetryableTransaction $retryableTransaction,
    ) {}

    /** @param list<string> $userIdsInBytes */
    public function revokeForUsers(array $userIdsInBytes): void
    {
        $this->revoke($userIdsInBytes, null);
    }

    public function revokeForClient(string $clientId): void
    {
        $this->revoke([], Uuid::fromHexToBytes($clientId));
    }

    public function revokeForUserAndClient(string $userId, string $clientId): void
    {
        $this->revoke([Uuid::fromHexToBytes($userId)], Uuid::fromHexToBytes($clientId));
    }

    /** @param list<string> $userIds */
    private function revoke(array $userIds, ?string $clientId): void
    {
        if ($userIds === [] && $clientId === null) {
            return;
        }

        $this->retryableTransaction->run($this->connection, function() use ($userIds, $clientId): void {
            $conditions = ['`revoked_at` IS NULL'];
            $parameters = [];
            $types = [];
            if ($userIds !== []) {
                $conditions[] = '`user_id` IN (:userIds)';
                $parameters['userIds'] = $userIds;
                $types['userIds'] = ArrayParameterType::BINARY;
                // Credential changes already hold these locks; manual revocation must serialize with refresh rotation too.
                if ($clientId !== null) {
                    $this->connection->fetchFirstColumn(
                        'SELECT `id` FROM `user` WHERE `id` IN (:userIds) FOR UPDATE',
                        $parameters,
                        $types,
                    );
                }
            }
            if ($clientId !== null) {
                $conditions[] = '`pickware_oauth_client_id` = :clientId';
                $parameters['clientId'] = $clientId;
            }

            $where = implode(' AND ', $conditions);
            foreach ([PickwareOAuthAuthorizationCodeDefinition::ENTITY_NAME, PickwareOAuthRefreshTokenDefinition::ENTITY_NAME] as $table) {
                $this->connection->executeStatement(
                    <<<SQL
                        UPDATE `{$table}`
                        SET `revoked_at` = UTC_TIMESTAMP(3), `updated_at` = UTC_TIMESTAMP(3)
                        WHERE {$where}
                        SQL,
                    $parameters,
                    $types,
                );
            }
        });
    }
}
