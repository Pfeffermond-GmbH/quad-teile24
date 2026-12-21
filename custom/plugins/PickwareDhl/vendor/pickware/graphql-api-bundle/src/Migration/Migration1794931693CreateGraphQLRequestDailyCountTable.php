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

class Migration1794931693CreateGraphQLRequestDailyCountTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794931693;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                CREATE TABLE IF NOT EXISTS `pickware_graphql_request_daily_count` (
                    `id` BINARY(16) NOT NULL,
                    `day` DATE NOT NULL,
                    `token_id` BINARY(16) NULL,
                    `resolved_api_version` VARCHAR(32) NULL,
                    `status_classification` VARCHAR(64) NOT NULL,
                    `operation_type` VARCHAR(16) NULL,
                    `root_fields` JSON NULL,
                    `requests` INT UNSIGNED NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `pickware_graphql_request_daily_count.idx.day` (`day`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
