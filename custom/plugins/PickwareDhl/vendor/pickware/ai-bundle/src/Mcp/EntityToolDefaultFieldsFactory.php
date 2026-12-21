<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;

class EntityToolDefaultFieldsFactory
{
    /**
     * Common entities get curated business identifiers so the LLM can work with useful context
     * without receiving unnecessary personal or payload-heavy data. All other entities fall back
     * to their primary keys plus one lightweight identifier when available.
     *
     * @var array<string, list<string>>
     */
    private const CONFIGURED_DEFAULT_FIELDS = [
        OrderDefinition::ENTITY_NAME => [
            'id',
            'orderNumber',
        ],
        ProductDefinition::ENTITY_NAME => [
            'id',
            'productNumber',
            'name',
        ],
        CustomerDefinition::ENTITY_NAME => [
            'id',
            'customerNumber',
        ],
        AgentDefinition::ENTITY_NAME => [
            'id',
            'label',
        ],
    ];

    /** @var list<string> */
    private const LIGHTWEIGHT_IDENTIFIER_FIELD_NAMES = [
        'orderNumber',
        'productNumber',
        'customerNumber',
        'isoCode',
        'technicalName',
        'name',
        'title',
    ];

    /**
     * @return list<string>|null
     */
    public function getConfiguredDefaultFields(string $entityName): ?array
    {
        return self::CONFIGURED_DEFAULT_FIELDS[$entityName] ?? null;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    public function createDefaultFields(EntityDefinition $definition): array
    {
        return self::CONFIGURED_DEFAULT_FIELDS[$definition->getEntityName()] ?? $this->getLightweightDefaultFields($definition);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getLightweightDefaultFields(EntityDefinition $definition): array
    {
        $primaryKeyFields = $this->getPrimaryKeyFields($definition);
        $availableFieldNames = array_map(
            static fn(Field $field) => $field->getPropertyName(),
            array_filter(
                $definition->getFields()->getElements(),
                static fn(Field $field): bool => !$field->is(McpHidden::class),
            ),
        );

        foreach (self::LIGHTWEIGHT_IDENTIFIER_FIELD_NAMES as $fieldName) {
            if (in_array($fieldName, $availableFieldNames, true)) {
                return array_values(array_unique([...$primaryKeyFields, $fieldName]));
            }
        }

        return $primaryKeyFields;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getPrimaryKeyFields(EntityDefinition $definition): array
    {
        return array_values(array_map(
            static fn(Field $field) => $field->getPropertyName(),
            $definition->getPrimaryKeys()->getElements(),
        ));
    }
}
