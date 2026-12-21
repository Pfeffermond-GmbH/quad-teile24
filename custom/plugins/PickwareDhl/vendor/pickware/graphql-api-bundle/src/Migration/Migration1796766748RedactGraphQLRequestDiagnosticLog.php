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

class Migration1796766748RedactGraphQLRequestDiagnosticLog extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1796766748;
    }

    public function update(Connection $connection): void
    {
        // Stored request bodies may contain plain-text passwords. TRUNCATE drops them in constant time, while redacting
        // them row by row would be an unbounded pass over a log that only serves short-lived support diagnosis.
        $connection->executeStatement('TRUNCATE TABLE `pickware_graphql_request_diagnostic_log`');
        $connection->executeStatement(
            'ALTER TABLE `pickware_graphql_request_diagnostic_log`
                MODIFY COLUMN `request_body` LONGTEXT NULL;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
