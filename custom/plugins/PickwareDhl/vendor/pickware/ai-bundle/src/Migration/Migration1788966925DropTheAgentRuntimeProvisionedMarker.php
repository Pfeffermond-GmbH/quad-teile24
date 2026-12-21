<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1788966925DropTheAgentRuntimeProvisionedMarker extends MigrationStep
{
    private const PROVISIONED_MARKER_KEY = 'PickwareAiBundle.config.agentRuntimeTenantProvisioned';

    public function getCreationTimestamp(): int
    {
        return 1788966925;
    }

    public function update(Connection $connection): void
    {
        // The shop no longer keeps a standing claim that its tenant is provisioned; it records what
        // it published and asks the platform whether that is being served. One row per shop, so it
        // is deleted here rather than left to be wondered about.
        $connection->executeStatement(
            'DELETE FROM `system_config` WHERE `configuration_key` = :configurationKey',
            ['configurationKey' => self::PROVISIONED_MARKER_KEY],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
