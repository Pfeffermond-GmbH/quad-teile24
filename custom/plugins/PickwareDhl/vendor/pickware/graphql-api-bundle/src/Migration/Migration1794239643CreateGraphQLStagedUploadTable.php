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

class Migration1794239643CreateGraphQLStagedUploadTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794239643;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                CREATE TABLE IF NOT EXISTS `pickware_graphql_staged_upload` (
                    `id` BINARY(16) NOT NULL,
                    `integration_id` BINARY(16) NOT NULL,
                    `file_name` VARCHAR(255) NOT NULL,
                    `mime_type` VARCHAR(255) NOT NULL,
                    `file_size_in_bytes` INT UNSIGNED NOT NULL,
                    `uploaded_at` DATETIME(3) NULL,
                    `expires_at` DATETIME(3) NOT NULL,
                    `created_at` DATETIME(3) NOT NULL,
                    `updated_at` DATETIME(3) NULL,
                    PRIMARY KEY (`id`),
                    KEY `pickware_graphql_staged_upload.idx.integration_id` (`integration_id`),
                    KEY `pickware_graphql_staged_upload.idx.expires_at` (`expires_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
