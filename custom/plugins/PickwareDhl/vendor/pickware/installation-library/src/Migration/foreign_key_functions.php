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
 * Renames a foreign key constraint if it exists but has a different name than expected.
 * This is useful for fixing foreign key constraints that were created with incorrect syntax
 * in older MySQL versions.
 *
 * Prior to MySQL 8.0.16, the index name after FOREIGN KEY was used as the constraint name.
 * Since MySQL 8.0.16+, using ADD FOREIGN KEY without CONSTRAINT results in auto-generated names.
 *
 * @param array<string>|string $columnNames Single column name or array of column names for composite FKs
 * @param array<string>|string $referencedColumns Single column name or array of column names for composite FKs
 */
function renameForeignKeyIfNeeded(
    Connection $connection,
    string $tableName,
    string $newConstraintName,
    array|string $columnNames,
    string $referencedTable,
    array|string $referencedColumns,
    string $onDelete,
): void {
    // Normalize to arrays for consistent handling
    $columns = is_array($columnNames) ? $columnNames : [$columnNames];
    $refColumns = is_array($referencedColumns) ? $referencedColumns : [$referencedColumns];

    // Check if the constraint already has the correct name
    $constraintExists = $connection->fetchOne(
        'SELECT COUNT(*)
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = :tableName
            AND CONSTRAINT_NAME = :constraintName
            AND CONSTRAINT_TYPE = "FOREIGN KEY"',
        [
            'tableName' => $tableName,
            'constraintName' => $newConstraintName,
        ],
    );

    if ($constraintExists > 0) {
        // Constraint already has the correct name, nothing to do
        return;
    }

    // Find the actual constraint name by matching on the first column
    $actualConstraintName = $connection->fetchOne(
        'SELECT CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = :tableName
            AND COLUMN_NAME = :columnName
            AND REFERENCED_TABLE_NAME = :referencedTable
            AND REFERENCED_COLUMN_NAME = :referencedColumn',
        [
            'tableName' => $tableName,
            'columnName' => $columns[0],
            'referencedTable' => $referencedTable,
            'referencedColumn' => $refColumns[0],
        ],
    );

    if ($actualConstraintName === false) {
        // Foreign key doesn't exist, skip
        return;
    }

    // Find the actual index name supporting this foreign key.
    // In MySQL/MariaDB, the backing index for a FK constraint is always named the same as the constraint
    // itself (unless it reuses a pre-existing index like PRIMARY). Filtering by INDEX_NAME avoids
    // ambiguity when multiple indices cover the same column.
    $actualIndexName = $connection->fetchOne(
        'SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = :tableName
            AND INDEX_NAME = :constraintName
        LIMIT 1',
        [
            'tableName' => $tableName,
            'constraintName' => $actualConstraintName,
        ],
    );

    // Drop the old constraint and its backing index, then recreate with the correct name.
    // The backing index has the same name as the constraint (confirmed by the query above).
    // If no such index exists, the FK is backed by the PRIMARY index, which must not be dropped.
    if ($actualIndexName !== false) {
        $connection->executeStatement(sprintf(
            'ALTER TABLE `%s`
            DROP FOREIGN KEY `%s`,
            DROP INDEX `%s`',
            $tableName,
            $actualConstraintName,
            $actualIndexName,
        ));
    } else {
        // FK is backed by the PRIMARY index — only drop the FK constraint.
        $connection->executeStatement(sprintf(
            'ALTER TABLE `%s`
            DROP FOREIGN KEY `%s`',
            $tableName,
            $actualConstraintName,
        ));
    }

    // Build column lists for the new constraint
    $columnList = implode('`, `', $columns);
    $refColumnList = implode('`, `', $refColumns);

    $connection->executeStatement(sprintf(
        'ALTER TABLE `%s`
        ADD CONSTRAINT `%s`
            FOREIGN KEY (`%s`)
            REFERENCES `%s` (`%s`)
            ON DELETE %s
            ON UPDATE CASCADE',
        $tableName,
        $newConstraintName,
        $columnList,
        $referencedTable,
        $refColumnList,
        $onDelete,
    ));
}
