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

class Migration1793027680AddShipmentCreatedAtIndex extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1793027680;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_shipping_shipment`
             ADD INDEX `pickware_shipping_shipment.idx.created_at` (`created_at`);',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
