<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1778064075CreatePickwareMailTemplateBackupSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1778064075;
    }

    public function update(Connection $db): void
    {
        $db->executeStatement(
            'CREATE TABLE `pickware_shopware_mail_template_mail_template` (
                `id` BINARY(16) NOT NULL,
                `technical_name` VARCHAR(255) NOT NULL,
                `mail_template_id` BINARY(16) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE INDEX `pickware_shopware_mail_template.uidx.technical_name` (`technical_name`),
                INDEX `pickware_shopware_mail_template.idx.mail_template_id` (`mail_template_id`),
                CONSTRAINT `pickware_shopware_mail_template.fk.mail_template_id`
                    FOREIGN KEY (`mail_template_id`)
                    REFERENCES `mail_template` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $db->executeStatement(
            'CREATE TABLE `pickware_shopware_mail_template_mail_template_translation` (
                `pickware_shopware_mail_template_mail_template_id` BINARY(16) NOT NULL,
                `language_id` BINARY(16) NOT NULL,
                `content_html` LONGTEXT NULL,
                `content_plain` LONGTEXT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`pickware_shopware_mail_template_mail_template_id`, `language_id`),
                INDEX `pickware_shopware_mail_template_translation.idx.language_id` (`language_id`),
                CONSTRAINT `pickware_shopware_mail_template_translation.fk.mail_template`
                    FOREIGN KEY (`pickware_shopware_mail_template_mail_template_id`)
                    REFERENCES `pickware_shopware_mail_template_mail_template` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_shopware_mail_template_translation.fk.language_id`
                    FOREIGN KEY (`language_id`)
                    REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $db): void {}
}
