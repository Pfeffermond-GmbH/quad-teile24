<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\Migration;

use Doctrine\DBAL\Connection;

/**
 * Adds every index that the table does not have yet, in one `ALTER TABLE`, so that a table whose row count grows with
 * business data is read once however many indexes are missing.
 *
 * Adding only what is missing is also what makes a partial rerun safe. Dropping before adding, the way an index
 * migration usually achieves that, is not an option for an index that begins with a foreign key column: the constraint
 * adopts such an index, and MySQL then refuses to drop it.
 *
 * `ALGORITHM=INPLACE, LOCK=NONE` is what InnoDB does for a secondary index anyway. Pinning it means a server that
 * cannot honor it fails loudly instead of silently rebuilding the table with writes blocked — at the price of holding
 * every concurrent write in the online alter log (`innodb_online_alter_log_max_size`, 128 MB by default) until the
 * build ends.
 *
 * @param array<string, string> $columnListsByIndexName index name => the column list as it appears in `ADD INDEX`,
 * e.g. `'my_table.idx.type_created_at' => '`type`, `created_at`'`
 */
function addIndexesIfMissing(Connection $connection, string $tableName, array $columnListsByIndexName): void
{
    $additions = [];
    foreach ($columnListsByIndexName as $indexName => $columnList) {
        $indexExists = $connection->fetchOne(
            'SELECT 1
            FROM `INFORMATION_SCHEMA`.`STATISTICS`
            WHERE
                `TABLE_NAME` = ?
                AND `INDEX_NAME` = ?
                AND `TABLE_SCHEMA` = DATABASE()',
            [
                $tableName,
                $indexName,
            ],
        );
        if (!$indexExists) {
            $additions[] = sprintf('ADD INDEX `%s` (%s)', $indexName, $columnList);
        }
    }

    if (count($additions) === 0) {
        return;
    }

    $connection->executeStatement(sprintf(
        'ALTER TABLE `%s` %s, ALGORITHM=INPLACE, LOCK=NONE',
        $tableName,
        implode(', ', $additions),
    ));
}

/**
 * Drops an index from a table if it exists. This function safely checks for the existence of an index
 * before attempting to drop it, preventing errors when the index might not exist.
 */
function dropIndexIfExists(Connection $connection, string $tableName, string $indexName): void
{
    // Check if the index exists before attempting to drop it
    $indexExists = $connection->fetchOne(
        'SELECT 1
        FROM `INFORMATION_SCHEMA`.`STATISTICS`
        WHERE
            `TABLE_NAME` = ?
            AND `INDEX_NAME` = ?
            AND `TABLE_SCHEMA` = DATABASE()',
        [
            $tableName,
            $indexName,
        ],
    );

    if ($indexExists) {
        $connection->executeStatement(
            sprintf('ALTER TABLE `%s` DROP INDEX `%s`', $tableName, $indexName),
        );
    }
}

/**
 * Drops a constraint from a table if it exists. This function safely checks for the existence of a constraint
 * before attempting to drop it, preventing errors when the constraint might not exist.
 */
function dropConstraintIfExists(Connection $connection, string $tableName, string $constraintName): void
{
    // Check if the constraint exists before attempting to drop it
    $constraintExists = $connection->fetchOne(
        'SELECT 1
        FROM `INFORMATION_SCHEMA`.`TABLE_CONSTRAINTS`
        WHERE
            `TABLE_NAME` = ?
            AND `CONSTRAINT_NAME` = ?
            AND `TABLE_SCHEMA` = DATABASE()',
        [
            $tableName,
            $constraintName,
        ],
    );

    if ($constraintExists) {
        $connection->executeStatement(
            sprintf('ALTER TABLE `%s` DROP CONSTRAINT `%s`', $tableName, $constraintName),
        );
    }
}

/**
 * Makes an existing non-unique index unique. If the index does not exist or is already unique, this function
 * does nothing.
 */
function makeIndexUniqueIfNecessary(Connection $connection, string $tableName, string $indexName): void
{
    $indexInfo = $connection->fetchAllAssociative(
        sprintf('SHOW INDEX FROM `%s` WHERE Key_name = :indexName', $tableName),
        ['indexName' => $indexName],
    );

    if (count($indexInfo) === 0) {
        return;
    }

    if ((int) $indexInfo[0]['Non_unique'] === 0) {
        return;
    }

    $columns = array_map(fn(array $row) => '`' . $row['Column_name'] . '`', $indexInfo);
    $columnList = implode(', ', $columns);

    $connection->executeStatement(
        sprintf(
            'ALTER TABLE `%s` DROP INDEX `%s`, ADD UNIQUE INDEX `%s` (%s)',
            $tableName,
            $indexName,
            $indexName,
            $columnList,
        ),
    );
}
