<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1779789000AddPrivateKeyJwtClientAuthentication extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1779789000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_oauth_client`
                ADD COLUMN `token_endpoint_auth_method` VARCHAR(64) NULL AFTER `is_active`,
                ADD COLUMN `jwks_uri` TEXT NULL AFTER `token_endpoint_auth_method`,
                ADD COLUMN `token_endpoint_auth_signing_alg` VARCHAR(20) NULL AFTER `jwks_uri`;',
        );

        $connection->executeStatement(
            'UPDATE `pickware_oauth_client`
                SET `token_endpoint_auth_method` = IF(`is_confidential` = 1, \'client_secret_basic\', \'none\')
                WHERE `token_endpoint_auth_method` IS NULL;',
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_oauth_client`
                MODIFY COLUMN `token_endpoint_auth_method` VARCHAR(64) NOT NULL DEFAULT \'client_secret_basic\';',
        );

        $connection->executeStatement(
            'CREATE TABLE `pickware_oauth_client_assertion_jti` (
                `id` BINARY(16) NOT NULL,
                `pickware_oauth_client_id` BINARY(16) NOT NULL,
                `jti_hash` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_oauth_client_assertion_jti.uidx.client_jti` (`pickware_oauth_client_id`, `jti_hash`),
                INDEX `pickware_oauth_client_assertion_jti.idx.expires_at` (`expires_at`),
                CONSTRAINT `pickware_oauth_client_assertion_jti.fk.pickware_oauth_client`
                    FOREIGN KEY (`pickware_oauth_client_id`)
                    REFERENCES `pickware_oauth_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
