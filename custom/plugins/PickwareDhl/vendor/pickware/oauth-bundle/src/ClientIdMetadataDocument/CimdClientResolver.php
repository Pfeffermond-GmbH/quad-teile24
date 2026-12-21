<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ClientIdMetadataDocument;

use Doctrine\DBAL\Connection;

class CimdClientResolver
{
    public function __construct(
        private readonly CimdMetadataFetcher $fetcher,
        private readonly CimdMetadataCache $cache,
        private readonly Connection $connection,
    ) {}

    public function isCimdClientId(string $clientId): bool
    {
        if ($clientId === '' || mb_strlen($clientId) > CimdConfiguration::MAX_CLIENT_ID_URL_LENGTH) {
            return false;
        }

        $parsed = parse_url($clientId);
        if ($parsed === false || !isset($parsed['host'])) {
            return false;
        }

        // HTTPS enforcement lives in the SSRF guard so allowlisted HTTP test fixtures still route as CIMD.
        $scheme = mb_strtolower($parsed['scheme'] ?? '');

        return $scheme === 'https' || $scheme === 'http';
    }

    /**
     * @throws CimdException
     */
    public function resolve(string $url): CimdMetadataDocument
    {
        return $this->cache->get($url)?->asCacheHit() ?? $this->fetch($url);
    }

    /**
     * @throws CimdException
     */
    public function refresh(string $url): CimdMetadataDocument
    {
        $this->cache->delete($url);

        return $this->fetch($url);
    }

    private function fetch(string $url): CimdMetadataDocument
    {
        $lastFetchedAt = $this->connection->fetchOne(
            'SELECT `cimd_last_fetched_at` FROM `pickware_oauth_client` WHERE `client_id` = :url',
            ['url' => $url],
        );

        return $this->fetcher->fetch($url)->withPreviousFetch($lastFetchedAt === false ? null : $lastFetchedAt);
    }
}
