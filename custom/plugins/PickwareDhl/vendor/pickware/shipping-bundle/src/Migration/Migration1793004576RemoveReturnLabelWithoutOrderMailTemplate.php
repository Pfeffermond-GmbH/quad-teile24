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

class Migration1793004576RemoveReturnLabelWithoutOrderMailTemplate extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1793004576;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                DELETE `mail_template`
                FROM `mail_template`
                INNER JOIN `mail_template_type`
                    ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                WHERE `mail_template_type`.`technical_name` = :technicalName
                SQL,
            ['technicalName' => 'pickware_shipping_bundle_return_label_without_order'],
        );
        $connection->executeStatement(
            'DELETE FROM `mail_template_type` WHERE `technical_name` = :technicalName',
            ['technicalName' => 'pickware_shipping_bundle_return_label_without_order'],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
