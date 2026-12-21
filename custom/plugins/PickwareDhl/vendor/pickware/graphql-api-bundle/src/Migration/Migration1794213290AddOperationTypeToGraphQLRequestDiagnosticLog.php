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

class Migration1794213290AddOperationTypeToGraphQLRequestDiagnosticLog extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794213290;
    }

    public function update(Connection $connection): void
    {
        // A nullable column appended last is added instantly on MySQL 8 and MariaDB, without rebuilding the log.
        $connection->executeStatement(
            'ALTER TABLE `pickware_graphql_request_diagnostic_log`
                ADD COLUMN `operation_type` VARCHAR(16) NULL;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
