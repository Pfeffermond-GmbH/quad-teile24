<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\SystemConfig;

use Doctrine\DBAL\Connection;

class SystemConfigUninstaller
{
    public function __construct(private readonly Connection $connection) {}

    public function uninstallConfigDomain(string $configDomain): void
    {
        $this->connection->executeStatement(
            'DELETE FROM `system_config`
                WHERE `configuration_key` LIKE :domain',
            [
                'domain' => $configDomain . '.%',
            ],
        );
    }
}
