<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\PrivateKeyJwt;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\BusinessDomainBundle\TableBusinessDomain;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;

#[TableBusinessDomain('pickware_oauth_client_assertion_jti', Domain::System)]
class ClientAssertionJtiRepository
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function storeOnce(string $clientDalId, string $jti, DateTimeImmutable $expiresAt): bool
    {
        try {
            $this->connection->insert('pickware_oauth_client_assertion_jti', [
                'id' => Uuid::fromHexToBytes(Uuid::randomHex()),
                'pickware_oauth_client_id' => Uuid::fromHexToBytes($clientDalId),
                'jti_hash' => hash('sha256', $jti),
                'expires_at' => $expiresAt
                    ->setTimezone(new DateTimeZone('UTC'))
                    ->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
