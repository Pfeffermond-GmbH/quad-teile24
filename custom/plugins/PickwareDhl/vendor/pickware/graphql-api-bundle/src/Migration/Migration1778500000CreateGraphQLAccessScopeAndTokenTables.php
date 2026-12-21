<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Creates the persistence layer for the Pickware GraphQL access-scope model
 * (scopes table, API-token table, and the per-token scope-assignment join table).
 */
class Migration1778500000CreateGraphQLAccessScopeAndTokenTables extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1778500000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_graphql_access_scope` (
                `id` BINARY(16) NOT NULL,
                `technical_name` VARCHAR(255) NOT NULL,
                `read_acl_privileges` JSON NOT NULL,
                `write_acl_privileges` JSON NOT NULL,
                `deprecated` TINYINT(1) NOT NULL DEFAULT 0,
                `replacement_technical_name` VARCHAR(255) NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_graphql_access_scope.uidx.technical_name` (`technical_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_graphql_api_token` (
                `id` BINARY(16) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `integration_id` BINARY(16) NOT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by_id` BINARY(16) NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_graphql_api_token.uidx.integration_id` (`integration_id`),
                KEY `pickware_graphql_api_token.idx.created_by_id` (`created_by_id`),
                CONSTRAINT `pickware_graphql_api_token.fk.integration_id`
                    FOREIGN KEY (`integration_id`) REFERENCES `integration` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_graphql_api_token.fk.created_by_id`
                    FOREIGN KEY (`created_by_id`) REFERENCES `user` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_graphql_api_token_access_scope` (
                `id` BINARY(16) NOT NULL,
                `token_id` BINARY(16) NOT NULL,
                `access_scope_id` BINARY(16) NOT NULL,
                -- ENUM locks the closed (`read`, `write`) domain at the schema level.
                `access_level` ENUM(\'read\', \'write\') NOT NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_graphql_api_token_access_scope.uidx.token_scope` (`token_id`, `access_scope_id`),
                KEY `pickware_graphql_api_token_access_scope.idx.access_scope_id` (`access_scope_id`),
                CONSTRAINT `pickware_graphql_api_token_access_scope.fk.token`
                    FOREIGN KEY (`token_id`) REFERENCES `pickware_graphql_api_token` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_graphql_api_token_access_scope.fk.scope`
                    FOREIGN KEY (`access_scope_id`) REFERENCES `pickware_graphql_access_scope` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void
    {
        // Destructive cleanup is intentionally empty: tables drop with the
        // bundle uninstall flow.
    }
}
