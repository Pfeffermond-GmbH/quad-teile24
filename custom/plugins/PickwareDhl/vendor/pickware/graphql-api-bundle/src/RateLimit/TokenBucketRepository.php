<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\RateLimit;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use LogicException;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\BusinessDomainBundle\TableBusinessDomain;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlApiBundle\PickwareGraphqlEnterpriseRateLimitProdFeatureFlag;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * The only class that touches the `pickware_graphql_rate_limit_bucket`
 * table. Performs the atomic refill-and-charge in a single SQL
 * statement so two concurrent requests can never both succeed against
 * the same bucket and never both fail when only one of them should.
 *
 * Time is sourced from MariaDB (`UTC_TIMESTAMP(6)`) instead of PHP so
 * any two app servers compute the same refill amount for the same row.
 *
 * The row holds the Professional plan limits. While
 * {@see PickwareGraphqlEnterpriseRateLimitProdFeatureFlag} is active, the
 * Enterprise plan limits replace them in every statement, so a plan change
 * takes effect with the next request without rewriting the row.
 */
#[TableBusinessDomain('pickware_graphql_rate_limit_bucket', Domain::System)]
final class TokenBucketRepository
{
    /**
     * Singleton primary key. The table holds at most one row per
     * installation; the migration seeds this id and the repository
     * looks it up directly so duplicate rows surface as a primary-key
     * violation instead of being silently used.
     */
    public const SINGLETON_ID = '73a4c8e91f5b426d8a3c5e7f9b0d1f01';

    public const DEFAULT_BUCKET_SIZE = 5000;
    public const DEFAULT_RESTORE_RATE = 500;
    public const ENTERPRISE_BUCKET_SIZE = 20000;
    public const ENTERPRISE_RESTORE_RATE = 2000;

    public function __construct(
        private readonly Connection $connection,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    /**
     * Attempts to deduct `$requestedCost` from the bucket. Returns a
     * fresh status snapshot in both outcomes so the controller has the
     * same data to surface on success and failure.
     *
     * Caller contract:
     *  - {@see MaxCostExceededException} is thrown when the cost
     *    exceeds the bucket size — the bucket is left untouched.
     *  - {@see ThrottledException} is thrown when the bucket has the
     *    capacity in principle but not the points right now — the
     *    bucket is left untouched.
     *  - On success the bucket is decremented and the returned status
     *    reflects the *post-charge* state.
     *
     * @return ThrottleStatus post-charge snapshot.
     */
    public function charge(int $requestedCost): ThrottleStatus
    {
        if ($requestedCost < 0) {
            throw new LogicException(sprintf(
                'TokenBucketRepository::charge() requires a non-negative cost, got %d.',
                $requestedCost,
            ));
        }

        // Single atomic statement: refill into the in-line projected
        // value, then deduct. The WHERE clause repeats the same
        // projection so the UPDATE only fires when the projected
        // balance can cover the cost. `affectedRows == 0` means
        // either:
        //   - the projected balance is below the cost (throttle), or
        //   - the cost exceeds the bucket size (cap exceeded).
        // We disambiguate by re-reading the bucket state below.
        [$bucketSize, $restoreRate] = $this->getBucketSizeAndRestoreRateSqlExpressions();
        $affected = $this->connection->executeStatement(
            "UPDATE `pickware_graphql_rate_limit_bucket`
                SET `available_points` = LEAST(
                        {$bucketSize},
                        `available_points`
                            + TIMESTAMPDIFF(MICROSECOND, `last_refill_at`, UTC_TIMESTAMP(3)) / 1000000 * {$restoreRate}
                    ) - :cost,
                    `last_refill_at` = UTC_TIMESTAMP(3),
                    `updated_at` = UTC_TIMESTAMP(3)
              WHERE `id` = :id
                AND :cost <= {$bucketSize}
                AND LEAST(
                        {$bucketSize},
                        `available_points`
                            + TIMESTAMPDIFF(MICROSECOND, `last_refill_at`, UTC_TIMESTAMP(3)) / 1000000 * {$restoreRate}
                    ) >= :cost",
            [
                'id' => Uuid::fromHexToBytes(self::SINGLETON_ID),
                'cost' => $requestedCost,
            ],
            [
                'id' => ParameterType::BINARY,
                'cost' => ParameterType::INTEGER,
            ],
        );

        $status = $this->status();
        if ($affected === 1) {
            return $status;
        }

        if ($requestedCost > $status->maximumAvailable) {
            throw new MaxCostExceededException($requestedCost, $status->maximumAvailable, $status);
        }

        throw new ThrottledException($status, $requestedCost);
    }

    /**
     * Reads the bucket row and applies the refill formula in-line so
     * the caller sees the *currently visible* balance (i.e. what a
     * charge call would see right now). Used by the controller to
     * decorate successful responses with `throttleStatus`.
     */
    public function status(): ThrottleStatus
    {
        [$bucketSize, $restoreRate] = $this->getBucketSizeAndRestoreRateSqlExpressions();
        $row = $this->connection->fetchAssociative(
            "SELECT {$bucketSize} AS `bucket_size`,
                    {$restoreRate} AS `restore_rate`,
                    LEAST(
                        {$bucketSize},
                        `available_points`
                            + TIMESTAMPDIFF(MICROSECOND, `last_refill_at`, UTC_TIMESTAMP(3)) / 1000000 * {$restoreRate}
                    ) AS `currently_available`
               FROM `pickware_graphql_rate_limit_bucket`
              WHERE `id` = :id",
            ['id' => Uuid::fromHexToBytes(self::SINGLETON_ID)],
            ['id' => ParameterType::BINARY],
        );

        if ($row === false) {
            throw new LogicException(
                'pickware_graphql_rate_limit_bucket has no singleton row. '
                . 'The bundle migration must run before the GraphQL endpoint is exposed.',
            );
        }

        return new ThrottleStatus(
            maximumAvailable: (int) $row['bucket_size'],
            currentlyAvailable: max(0.0, (float) $row['currently_available']),
            restoreRate: (int) $row['restore_rate'],
        );
    }

    /**
     * @return array{string, string}
     */
    private function getBucketSizeAndRestoreRateSqlExpressions(): array
    {
        if ($this->featureFlagService->isActive(PickwareGraphqlEnterpriseRateLimitProdFeatureFlag::NAME)) {
            return [
                (string) self::ENTERPRISE_BUCKET_SIZE,
                (string) self::ENTERPRISE_RESTORE_RATE,
            ];
        }

        return [
            '`bucket_size`',
            '`restore_rate`',
        ];
    }
}
