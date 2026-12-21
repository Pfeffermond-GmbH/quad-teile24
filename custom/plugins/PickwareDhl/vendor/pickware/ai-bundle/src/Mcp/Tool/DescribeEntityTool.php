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

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\McpEntityVisibility;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Throwable;

#[McpToolNotDeferred]
#[McpTool(
    name: 'describe_entity',
    title: 'Describe entity',
    description: 'Returns the direct fields and one-hop associations of an entity type, including entities outside the important-entity catalog. Associations are grouped by what requesting them, or a field path through them, returns, mapping association names to entity types: "one/embedded" returns an object or null, "many/embedded" an array of objects, and "many/fetchMetadata" an object {entityName, filter} that is not a list of entities and must be passed to list_entities or search_entities; for a many-to-many association that entity can be the mapping entity. Examples for order: "stateMachineState.technicalName" (one/embedded) returns {"stateMachineState":{"technicalName":"..."}}, "lineItems.quantity" (many/fetchMetadata) returns {"lineItems":{"entityName":"order_line_item","filter":[...]}}. Along a nested path, the first to-many association decides. Authoritative for what is queryable, not for business semantics. Entity tools read only the live version; version reference fields do not make other versions queryable.',
    annotations: new ToolAnnotations(
        title: 'Describe entity',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class DescribeEntityTool extends AbstractEntityTool
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The entity type to describe.')]
        string $entityName,
    ): array {
        try {
            $definition = $this->getDefinition($entityName);
            $this->validateReadAccess($definition, new Criteria(), $this->contextResolver->getContext());
            $description = $this->describeDefinition($definition);

            $result = [
                'entityName' => $entityName,
                'fields' => $description['fields'],
            ];

            if (count($description['associations']) > 0) {
                $result['associations'] = $description['associations'];
            }

            return $result;
        } catch (ToolCallException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return array{fields: list<string>, associations: array<string, array<string, string>>}
     */
    private function describeDefinition(EntityDefinition $definition): array
    {
        $fields = [];
        $associations = [
            self::ASSOCIATION_RESULT_SHAPE_ONE_EMBEDDED => [],
            self::ASSOCIATION_RESULT_SHAPE_MANY_EMBEDDED => [],
            self::ASSOCIATION_RESULT_SHAPE_MANY_FETCH_METADATA => [],
        ];

        foreach ($definition->getFields() as $field) {
            if (McpEntityVisibility::isFieldHidden($definition, $field)) {
                continue;
            }

            $fieldName = $field->getPropertyName();
            if (in_array($fieldName, self::NON_FIELD_ACCESSOR_PARTS, true)) {
                continue;
            }

            if ($field instanceof AssociationField) {
                $association = $this->describeAssociationResultShape($definition, $field);
                $associations[$association['resultShape']][$fieldName] = $association['entityName'];
            } else {
                $fields[] = $fieldName;
            }
        }

        sort($fields);
        foreach ($associations as &$associationsOfShape) {
            ksort($associationsOfShape);
        }
        unset($associationsOfShape);

        return [
            'fields' => array_values(array_unique($fields)),
            'associations' => array_filter($associations, static fn(array $associationsOfShape) => $associationsOfShape !== []),
        ];
    }
}
