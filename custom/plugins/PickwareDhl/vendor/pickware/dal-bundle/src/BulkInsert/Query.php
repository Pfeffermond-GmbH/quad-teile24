<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\BulkInsert;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Identifier;
use Doctrine\DBAL\Types\Type;

/**
 * This is a copy of https://github.com/franzose/doctrine-bulk-insert
 */
class Query
{
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @param array<string, mixed>[] $dataset
     * @param array<string, int|string|Type|null> $types
     */
    public function execute(string $table, array $dataset, array $types = []): int
    {
        if (empty($dataset)) {
            return 0;
        }

        $sql = sql($this->connection->getDatabasePlatform(), new Identifier($table), $dataset);

        return $this->connection->executeStatement($sql, parameters($dataset), types($types, count($dataset)));
    }

    /**
     * @param array<string, mixed>[] $dataset
     * @param array<string, int|string|Type|null> $types
     */
    public function transactional(string $table, array $dataset, array $types = []): int
    {
        return $this->connection->transactional(fn() => $this->execute($table, $dataset, $types));
    }
}
