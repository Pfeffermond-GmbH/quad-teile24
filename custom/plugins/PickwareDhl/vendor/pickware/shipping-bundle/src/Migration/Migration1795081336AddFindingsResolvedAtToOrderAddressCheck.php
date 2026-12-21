<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1795081336AddFindingsResolvedAtToOrderAddressCheck extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795081336;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_shipping_order_address_check`
                    ADD COLUMN `findings_resolved_at` DATETIME(3) NULL AFTER `checked_at`,
                    ADD INDEX `idx.pw_shipping_order_address_check.checked_at` (`checked_at`),
                    ADD INDEX `idx.pw_shipping_order_address_check.findings_resolved_at` (`findings_resolved_at`);
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
