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

class Migration1792577897AddOrderDocumentTransmissionConfigToShippingMethodConfig extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792577897;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_shipping_shipping_method_config`
                    ADD COLUMN `order_document_transmission_configuration` JSON NULL
                        AFTER `customer_reference_configuration`
                SQL,
        );

        $connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_shipping_shipping_method_config`
                    SET `order_document_transmission_configuration` = JSON_OBJECT(
                        'documentTypeTechnicalNames', JSON_ARRAY()
                    )
                SQL,
        );

        $connection->executeStatement(
            <<<'SQL'
                ALTER TABLE `pickware_shipping_shipping_method_config`
                    CHANGE `order_document_transmission_configuration` `order_document_transmission_configuration` JSON NOT NULL
                SQL,
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
