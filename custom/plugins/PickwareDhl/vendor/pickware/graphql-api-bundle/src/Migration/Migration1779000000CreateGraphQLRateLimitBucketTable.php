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
use Pickware\GraphqlApiBundle\RateLimit\TokenBucketRepository;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Creates the per-installation token-bucket table for the cost-based
 * rate limiter and seeds the singleton row with the defaults documented
 * in `docs/graphql-rate-limiting-mvp.md`.
 *
 * The table holds exactly one row per installation. The row id is a fixed
 * singleton constant ({@see TokenBucketRepository::SINGLETON_ID}) so the
 * repository can locate it without a `LIMIT 1` and any duplicate insert
 * surfaces as a primary-key violation instead of silently producing two
 * conflicting buckets.
 */
class Migration1779000000CreateGraphQLRateLimitBucketTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1779000000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_graphql_rate_limit_bucket` (
                `id` BINARY(16) NOT NULL,
                `available_points` DOUBLE NOT NULL,
                `bucket_size` INT UNSIGNED NOT NULL,
                `restore_rate` INT UNSIGNED NOT NULL,
                `last_refill_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'INSERT IGNORE INTO `pickware_graphql_rate_limit_bucket`
                (`id`, `available_points`, `bucket_size`, `restore_rate`, `last_refill_at`, `created_at`)
             VALUES
                (UNHEX(:id), :available, :bucketSize, :restoreRate, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3))',
            [
                'id' => TokenBucketRepository::SINGLETON_ID,
                'available' => TokenBucketRepository::DEFAULT_BUCKET_SIZE,
                'bucketSize' => TokenBucketRepository::DEFAULT_BUCKET_SIZE,
                'restoreRate' => TokenBucketRepository::DEFAULT_RESTORE_RATE,
            ],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
