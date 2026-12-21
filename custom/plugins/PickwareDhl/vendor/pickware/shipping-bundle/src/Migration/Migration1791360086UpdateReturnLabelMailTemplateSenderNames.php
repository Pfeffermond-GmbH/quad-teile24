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

class Migration1791360086UpdateReturnLabelMailTemplateSenderNames extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1791360086;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `mail_template_translation`
                INNER JOIN `mail_template`
                    ON `mail_template`.`id` = `mail_template_translation`.`mail_template_id`
                INNER JOIN `mail_template_type`
                    ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                INNER JOIN `pickware_shipping_carrier`
                    ON `pickware_shipping_carrier`.`return_label_mail_template_type_technical_name` = `mail_template_type`.`technical_name`
                SET `mail_template_translation`.`sender_name` = :newSenderName
                WHERE `mail_template_translation`.`sender_name` = :previousSenderName
                SQL,
            [
                'previousSenderName' => '{{ shopName }}',
                'newSenderName' => "{{ salesChannel.translated.name ?? shopName ?? '' }}",
            ],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
