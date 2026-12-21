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

class Migration1792763086MakeEndOfDayReportConfirmedShipmentCountNullable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792763086;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_shipping_end_of_day_report`
                    MODIFY `confirmed_shipment_count` INT(11) NULL DEFAULT NULL
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
