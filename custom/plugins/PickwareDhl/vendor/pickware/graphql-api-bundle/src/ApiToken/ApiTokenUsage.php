<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

class ApiTokenUsage
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    // Shopware stamps `last_usage_at` whenever the token's integration obtains an OAuth access token.
    public function wasAnyNonSupportTokenUsedWithinDays(int $days): bool
    {
        return $this->connection->fetchOne(
            <<<'SQL'
                SELECT 1
                FROM `pickware_graphql_api_token` AS `token`
                INNER JOIN `integration` ON `integration`.`id` = `token`.`integration_id`
                WHERE `token`.`support_grant_id` IS NULL
                    AND `token`.`active` = 1
                    AND `integration`.`last_usage_at` >= UTC_TIMESTAMP(3) - INTERVAL :days DAY
                LIMIT 1
                SQL,
            ['days' => $days],
            ['days' => ParameterType::INTEGER],
        ) !== false;
    }
}
