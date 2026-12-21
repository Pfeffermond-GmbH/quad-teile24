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

class Migration1781172416AddSupportsReceiverAddressForShipmentsFlag extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1781172416;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_shipping_carrier`
                ADD COLUMN `supports_receiver_address_for_shipments` TINYINT(1) NOT NULL DEFAULT 1
                    AFTER `supports_sender_address_for_shipments`;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
