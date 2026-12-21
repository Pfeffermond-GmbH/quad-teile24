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
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Replaces `is_revoked TINYINT(1)` with `revoked_at DATETIME(3) NULL` on both OAuth state tables.
 */
class Migration1777970590ReplaceIsRevokedWithRevokedAt extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1777970590;
    }

    public function update(Connection $connection): void
    {
        $this->migrateRefreshTokenTable($connection);
        $this->migrateAuthorizationCodeTable($connection);
    }

    public function updateDestructive(Connection $connection): void {}

    private function migrateRefreshTokenTable(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_refresh_token`
                ADD COLUMN `revoked_at` DATETIME(3) NULL AFTER `is_revoked`;
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                UPDATE `pickware_oauth_refresh_token`
                SET `revoked_at` = COALESCE(`updated_at`, `created_at`)
                WHERE `is_revoked` = 1;
                SQL,
        );

        // The composite `(user_id, pickware_oauth_client_id, revoked_at)` index must exist before
        // dropping the old single-column `idx.user_id`, because the FK on `user_id` requires a
        // covering index and MySQL refuses to drop the only one available.
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_refresh_token`
                ADD INDEX `pickware_oauth_refresh_token.idx.user_client_revoked_at` (`user_id`, `pickware_oauth_client_id`, `revoked_at`);
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_refresh_token`
                ADD INDEX `pickware_oauth_refresh_token.idx.revoked_at` (`revoked_at`);
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_refresh_token`
                DROP INDEX `pickware_oauth_refresh_token.idx.user_id`;
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_refresh_token`
                DROP COLUMN `is_revoked`;
                SQL,
        );
    }

    private function migrateAuthorizationCodeTable(Connection $connection): void
    {
        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_authorization_code`
                ADD COLUMN `revoked_at` DATETIME(3) NULL AFTER `is_revoked`;
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                UPDATE `pickware_oauth_authorization_code`
                SET `revoked_at` = COALESCE(`updated_at`, `created_at`)
                WHERE `is_revoked` = 1;
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_authorization_code`
                ADD INDEX `pickware_oauth_authorization_code.idx.revoked_at` (`revoked_at`);
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_authorization_code`
                DROP INDEX `pickware_oauth_authorization_code.idx.is_revoked_created_at`;
                SQL,
        );

        $connection->executeStatement(
            <<<SQL
                ALTER TABLE `pickware_oauth_authorization_code`
                DROP COLUMN `is_revoked`;
                SQL,
        );
    }
}
