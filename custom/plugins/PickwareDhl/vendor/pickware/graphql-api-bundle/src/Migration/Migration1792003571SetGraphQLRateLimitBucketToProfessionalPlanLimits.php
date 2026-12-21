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

class Migration1792003571SetGraphQLRateLimitBucketToProfessionalPlanLimits extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792003571;
    }

    public function update(Connection $connection): void
    {
        // Only the untouched initial limits are replaced, so limits raised by hand for a single shop survive.
        $connection->executeStatement(
            'UPDATE `pickware_graphql_rate_limit_bucket`
                SET `bucket_size` = 5000,
                    `restore_rate` = 500,
                    `available_points` = LEAST(`available_points`, 5000),
                    `updated_at` = UTC_TIMESTAMP(3)
              WHERE `bucket_size` = 20000
                AND `restore_rate` = 40',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
