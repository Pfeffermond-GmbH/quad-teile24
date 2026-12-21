<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Doctrine\DBAL\Connection;

// Reads the database directly: the SystemConfigService's memoized store would serve a worker that waited on the provisioning lock a stale, pre-mint value.
class FreshSystemConfigValueReader
{
    public function __construct(private readonly Connection $db) {}

    public function readBool(string $configurationKey): bool
    {
        return $this->read($configurationKey) === 'true';
    }

    /**
     * @return string The key's current value as a string ('true'/'false' for booleans), or '' while it is unset
     */
    public function read(string $configurationKey): string
    {
        // Newest row first with a fixed tie-breaker, so duplicate rows for one key are picked deterministically.
        $value = $this->db->fetchOne(
            'SELECT JSON_UNQUOTE(JSON_EXTRACT(`configuration_value`, \'$._value\'))
                FROM `system_config`
                WHERE `configuration_key` = :configurationKey
                    AND `sales_channel_id` IS NULL
                ORDER BY `created_at` DESC, `id` DESC
                LIMIT 1',
            ['configurationKey' => $configurationKey],
        );

        return is_string($value) ? $value : '';
    }
}
