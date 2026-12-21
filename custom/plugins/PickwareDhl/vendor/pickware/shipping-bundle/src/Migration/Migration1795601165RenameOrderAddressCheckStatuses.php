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

class Migration1795601165RenameOrderAddressCheckStatuses extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795601165;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                UPDATE `pickware_shipping_order_address_check`
                SET `status` = CASE `status`
                    WHEN 'ok' THEN 'format_checked'
                    WHEN 'verified_by_carrier' THEN 'confirmed_by_carrier'
                    WHEN 'warning' THEN 'possibly_invalid'
                    WHEN 'error' THEN 'invalid'
                    WHEN 'confirmed_by_merchant' THEN 'manually_confirmed'
                END
                WHERE `status` IN ('ok', 'verified_by_carrier', 'warning', 'error', 'confirmed_by_merchant');
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
