<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

/**
 * Translates DAL identifiers to the canonical GraphQL identifiers used in the
 * generated schema. The translation rules are part of the public contract;
 * changing any of them is a breaking change in the SDL diff.
 *
 * - Entity names: `pickware_erp_supplier` → `PickwareErpSupplier`
 * - Field names: `created_at` → `createdAt`
 * - Filter / Sort / Connection / Edge / SortField suffixes derived from the
 *   entity-derived type name.
 */
final class GraphQLTypeNameResolver
{
    public function typeNameForEntity(string $entityName, ?string $override = null): string
    {
        if ($override !== null) {
            return GraphQLTypeName::fromString($override)->value;
        }

        return self::pascalCase($entityName);
    }

    public function fieldName(string $dalFieldName): string
    {
        return self::camelCase($dalFieldName);
    }

    public function filterInputName(string $typeName): string
    {
        return $typeName . 'FilterInput';
    }

    public function connectionName(string $typeName): string
    {
        return $typeName . 'Connection';
    }

    public function edgeName(string $typeName): string
    {
        return $typeName . 'Edge';
    }

    private static function pascalCase(string $value): string
    {
        if (!preg_match('/[_\\s\\-]/', $value)) {
            return ucfirst($value);
        }

        $parts = preg_split('/[_\\s\\-]+/', $value) ?: [];

        return implode('', array_map(
            static fn(string $part): string => ucfirst(mb_strtolower($part)),
            array_filter($parts, static fn(string $part): bool => $part !== ''),
        ));
    }

    private static function camelCase(string $value): string
    {
        if (!preg_match('/[_\\s\\-]/', $value)) {
            return $value === '' ? '' : lcfirst($value);
        }

        $pascal = self::pascalCase($value);

        return $pascal === '' ? $pascal : lcfirst($pascal);
    }
}
