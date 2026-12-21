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

class Migration1777286320CreateOAuthTables extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1777286320;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_oauth_client` (
                `id` BINARY(16) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `client_id` VARCHAR(255) NOT NULL,
                `client_secret_hash` VARCHAR(255) NULL,
                `redirect_uris` JSON NOT NULL,
                `allowed_scopes` JSON NOT NULL,
                `is_confidential` TINYINT(1) NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                -- True when the client was created via the RFC 7591 Dynamic Client Registration
                -- endpoint (vs. operator-created in the admin UI). Surfaced on the consent screen
                -- so users can recognise self-registered third-party clients at a glance, and used
                -- by retention policy / cleanup tasks to treat DCR clients differently.
                `is_dynamically_registered` TINYINT(1) NOT NULL DEFAULT 0,
                -- RFC 7591 §2 client metadata. Populated primarily by Dynamic Client Registration
                -- and surfaced on the consent screen and the operator-facing client detail view.
                `software_id` VARCHAR(255) NULL,
                `software_version` VARCHAR(255) NULL,
                `logo_uri` TEXT NULL,
                `client_uri` TEXT NULL,
                `tos_uri` TEXT NULL,
                `policy_uri` TEXT NULL,
                `contacts` JSON NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_oauth_client.uidx.client_id` (`client_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_oauth_authorization_code` (
                `id` BINARY(16) NOT NULL,
                -- SHA-256 hex digest of the issued plaintext authorization code (RFC 6749 §10.5).
                -- The plaintext leaves the server only once (in the redirect URI to the client) and
                -- is never persisted, so a read-only DB compromise cannot replay it.
                `code_hash` VARCHAR(64) NOT NULL,
                `pickware_oauth_client_id` BINARY(16) NOT NULL,
                `user_id` BINARY(16) NOT NULL,
                `scopes` JSON NOT NULL,
                `redirect_uri` VARCHAR(2048) NOT NULL,
                `code_challenge` VARCHAR(255) NULL,
                `code_challenge_method` VARCHAR(10) NULL,
                `expires_at` DATETIME(3) NOT NULL,
                `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_oauth_authorization_code.uidx.code_hash` (`code_hash`),
                -- Supports the cleanup task `DELETE WHERE expires_at < ...`
                INDEX `pickware_oauth_authorization_code.idx.expires_at` (`expires_at`),
                -- Supports the cleanup task `DELETE WHERE is_revoked = 1 AND created_at < ...`
                INDEX `pickware_oauth_authorization_code.idx.is_revoked_created_at` (`is_revoked`, `created_at`),
                CONSTRAINT `pickware_oauth_authorization_code.fk.pickware_oauth_client`
                    FOREIGN KEY (`pickware_oauth_client_id`)
                    REFERENCES `pickware_oauth_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_oauth_authorization_code.fk.user`
                    FOREIGN KEY (`user_id`)
                    REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );

        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS `pickware_oauth_refresh_token` (
                `id` BINARY(16) NOT NULL,
                -- SHA-256 hex digest of the issued plaintext refresh token (RFC 6749 §10.5).
                -- The plaintext is delivered to the client only at issuance time inside an encrypted
                -- envelope and is never persisted, so a read-only DB compromise cannot replay it.
                `token_hash` VARCHAR(64) NOT NULL,
                -- Stores the JWT `jti` (RFC 7519) of the access token this refresh token was paired with.
                `access_token_jti` VARCHAR(255) NOT NULL,
                `pickware_oauth_client_id` BINARY(16) NOT NULL,
                `user_id` BINARY(16) NOT NULL,
                `scopes` JSON NOT NULL,
                `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
                `expires_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL DEFAULT (UTC_TIMESTAMP(3)),
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pickware_oauth_refresh_token.uidx.token_hash` (`token_hash`),
                -- Supports the cleanup task `DELETE WHERE expires_at < ...`
                INDEX `pickware_oauth_refresh_token.idx.expires_at` (`expires_at`),
                -- Supports the user authorizations endpoint that filters refresh tokens by user.
                INDEX `pickware_oauth_refresh_token.idx.user_id` (`user_id`),
                CONSTRAINT `pickware_oauth_refresh_token.fk.pickware_oauth_client`
                    FOREIGN KEY (`pickware_oauth_client_id`)
                    REFERENCES `pickware_oauth_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `pickware_oauth_refresh_token.fk.user`
                    FOREIGN KEY (`user_id`)
                    REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
