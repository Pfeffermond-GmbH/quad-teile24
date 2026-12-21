<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Migration;

use Doctrine\DBAL\Connection;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1777973238AddRegistrationTypeToOAuthClient extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1777973238;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            sprintf(
                "ALTER TABLE `pickware_oauth_client`
                    ADD COLUMN `registration_type` VARCHAR(16) NOT NULL DEFAULT '%s' AFTER `is_dynamically_registered`,
                    ADD COLUMN `cimd_document_hash` VARCHAR(64) NULL AFTER `registration_type`,
                    ADD COLUMN `cimd_last_fetched_at` DATETIME(3) NULL AFTER `cimd_document_hash`",
                ClientRegistrationType::Operator->value,
            ),
        );

        $connection->executeStatement(
            'UPDATE `pickware_oauth_client`
             SET `registration_type` = :dcrRegistrationType
             WHERE `is_dynamically_registered` = 1',
            ['dcrRegistrationType' => ClientRegistrationType::DynamicClientRegistration->value],
        );

        $connection->executeStatement(
            'ALTER TABLE `pickware_oauth_client`
                DROP COLUMN `is_dynamically_registered`',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
