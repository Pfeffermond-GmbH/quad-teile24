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

class Migration1779100000CreateGraphQLRequestDiagnosticLogTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1779100000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_graphql_request_diagnostic_log` (
                `id` BINARY(16) NOT NULL,
                `request_id` VARCHAR(255) NOT NULL,
                `requested_api_version` VARCHAR(32) NOT NULL,
                `resolved_api_version` VARCHAR(32) NULL,
                `operation_name` VARCHAR(255) NULL,
                `request_body` LONGTEXT NOT NULL,
                `response_body` LONGTEXT NULL,
                `http_status` SMALLINT UNSIGNED NULL,
                `status_classification` VARCHAR(64) NOT NULL,
                `error_phase` VARCHAR(64) NULL,
                `integration_id` BINARY(16) NULL,
                `token_id` BINARY(16) NULL,
                `requested_query_cost` INT UNSIGNED NULL,
                `throttle_status` JSON NULL,
                `started_at` DATETIME(3) NOT NULL,
                `runtime_ms` INT UNSIGNED NOT NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                PRIMARY KEY (`id`),
                KEY `pickware_graphql_request_diagnostic_log.idx.request_id` (`request_id`),
                KEY `pickware_graphql_request_diagnostic_log.idx.created_at` (`created_at`),
                KEY `pickware_graphql_request_diagnostic_log.idx.integration_id` (`integration_id`),
                KEY `pickware_graphql_request_diagnostic_log.idx.token_id` (`token_id`),
                KEY `pickware_graphql_request_diagnostic_log.idx.operation_name` (`operation_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
