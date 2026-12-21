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

class Migration1789241000AddSupportAccessWriteGrantedToGraphQLApiToken extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1789241000;
    }

    public function update(Connection $connection): void
    {
        // Existing support tokens were all issued with write access, so they keep it rather than losing it on update.
        $connection->executeStatement(
            'ALTER TABLE `pickware_graphql_api_token`
                ADD COLUMN `support_access_write_granted` TINYINT(1) NOT NULL DEFAULT 0
                    AFTER `support_access_valid_until`;',
        );
        $connection->executeStatement(
            'UPDATE `pickware_graphql_api_token`
             SET `support_access_write_granted` = 1
             WHERE `support_grant_id` IS NOT NULL;',
        );
    }

    public function updateDestructive(Connection $connection): void
    {
        // Destructive cleanup is intentionally empty: tables drop with the
        // bundle uninstall flow.
    }
}
