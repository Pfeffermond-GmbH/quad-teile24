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

class Migration1789161913AddSupportAccessToGraphQLApiToken extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1789161913;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_graphql_api_token`
                ADD COLUMN `support_grant_id` BINARY(16) NULL AFTER `created_by_id`,
                ADD COLUMN `support_access_valid_until` DATETIME(3) NULL AFTER `support_grant_id`,
                ADD UNIQUE KEY `pickware_graphql_api_token.uidx.support_grant_id` (`support_grant_id`);',
        );
    }

    public function updateDestructive(Connection $connection): void
    {
        // Destructive cleanup is intentionally empty: tables drop with the
        // bundle uninstall flow.
    }
}
