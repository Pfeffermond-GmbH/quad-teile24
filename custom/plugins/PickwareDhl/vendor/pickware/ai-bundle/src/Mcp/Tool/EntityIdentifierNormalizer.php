<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use InvalidArgumentException;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;

class EntityIdentifierNormalizer
{
    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    public function getPrimaryKeyFieldNames(EntityDefinition $definition, bool $includeVersionFields = true): array
    {
        return array_values(array_filter(
            array_map(
                static fn($field) => !$includeVersionFields && ($field instanceof ReferenceVersionField || $field instanceof VersionField) ? null : $field->getPropertyName(),
                $definition->getPrimaryKeys()->getElements(),
            ),
        ));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string>|string $id
     * @return list<string>
     */
    public function getValidationErrors(EntityDefinition $definition, string|array $id): array
    {
        if (!is_array($id)) {
            return [];
        }

        $primaryKeyFieldNames = $this->getPrimaryKeyFieldNames($definition);
        if (count($primaryKeyFieldNames) === 1) {
            if (count($id) === 1 && array_key_exists($primaryKeyFieldNames[0], $id)) {
                return [];
            }

            return [
                sprintf(
                    '%s uses the single primary key field "%s". Pass the identifier as a string. To look up by other fields, use list_entities or search_entities with filters.',
                    $definition->getEntityName(),
                    $primaryKeyFieldNames[0],
                ),
            ];
        }

        $providedFieldNames = array_keys($id);
        sort($providedFieldNames);

        $expectedFieldNames = $primaryKeyFieldNames;
        sort($expectedFieldNames);

        if ($providedFieldNames === $expectedFieldNames) {
            return [];
        }

        return [
            sprintf(
                '%s expects the combined primary key fields %s, but received %s.',
                $definition->getEntityName(),
                implode(', ', $expectedFieldNames),
                implode(', ', $providedFieldNames),
            ),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string>|string $id
     * @return array<string, string>|string
     */
    public function normalizeForCriteria(EntityDefinition $definition, string|array $id): string|array
    {
        if (!is_array($id)) {
            return $id;
        }

        $primaryKeyFieldNames = $this->getPrimaryKeyFieldNames($definition);
        if (count($primaryKeyFieldNames) === 1 && count($id) === 1 && array_key_exists($primaryKeyFieldNames[0], $id)) {
            return $id[$primaryKeyFieldNames[0]];
        }

        return $id;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string>|string $id
     * @return array<string, string>
     */
    public function normalizeToPrimaryKeyPayload(EntityDefinition $definition, string|array $id, bool $includeVersionFields = true): array
    {
        $primaryKeyFieldNames = $this->getPrimaryKeyFieldNames($definition, $includeVersionFields);

        if (!is_array($id)) {
            if (count($primaryKeyFieldNames) !== 1) {
                throw new InvalidArgumentException(sprintf(
                    '%s expects the combined primary key fields %s.',
                    $definition->getEntityName(),
                    implode(', ', $primaryKeyFieldNames),
                ));
            }

            return [$primaryKeyFieldNames[0] => $id];
        }

        $providedFieldNames = array_keys($id);
        sort($providedFieldNames);
        $expectedFieldNames = $primaryKeyFieldNames;
        sort($expectedFieldNames);

        if ($providedFieldNames !== $expectedFieldNames) {
            throw new InvalidArgumentException(sprintf(
                '%s expects the primary key fields %s, but received %s.',
                $definition->getEntityName(),
                implode(', ', $expectedFieldNames),
                implode(', ', $providedFieldNames),
            ));
        }

        return $id;
    }
}
