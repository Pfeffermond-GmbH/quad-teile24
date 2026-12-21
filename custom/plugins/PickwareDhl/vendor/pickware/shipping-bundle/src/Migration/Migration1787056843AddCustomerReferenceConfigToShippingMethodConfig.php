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

class Migration1787056843AddCustomerReferenceConfigToShippingMethodConfig extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1787056843;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_shipping_shipping_method_config`
                ADD COLUMN `customer_reference_configuration` JSON NULL
                    AFTER `address_configuration`',
        );

        $connection->executeStatement(
            'UPDATE `pickware_shipping_shipping_method_config`
                SET `customer_reference_configuration` = JSON_OBJECT(
                    "source", "order-number",
                    "orderCustomFieldName", NULL
                )',
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_shipping_shipping_method_config`
                CHANGE `customer_reference_configuration` `customer_reference_configuration` JSON NOT NULL;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
