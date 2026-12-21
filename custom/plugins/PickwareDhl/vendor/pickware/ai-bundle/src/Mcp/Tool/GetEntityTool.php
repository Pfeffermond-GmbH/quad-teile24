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
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Throwable;

#[McpToolNotDeferred]
#[McpTool(
    name: 'get_entity',
    title: 'Get entity',
    description: 'Gets a single entity by its known identifier. Use this instead of text search when an ID is known. It operates in the live entity context and cannot retrieve draft or non-live versions; do not present a missing live entity as proof that another version does not exist. A failed or permission-denied call is unavailable data, not an empty entity or numeric zero.',
    annotations: new ToolAnnotations(
        title: 'Get entity',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class GetEntityTool extends AbstractEntityTool
{
    /**
     * @param array<string, string>|string $id
     * @param list<string>|null $fields
     * @return array<string, mixed>
     */
    #[Schema(properties: [
        'id' => [
            'type' => [
                'object',
                'string',
            ],
            'additionalProperties' => ['type' => 'string'],
        ],
    ])]
    public function __invoke(
        #[Schema(description: 'The type of entity to retrieve.')]
        string $entityName,
        #[Schema(description: 'The identifier of the entity to retrieve. Pass a unique identifier string for single-field primary keys, or an object that maps exactly the primary-key field names to values for combined primary keys. If you only know other field values, use list_entities or search_entities with filters instead.')]
        string|array $id,
        #[Schema(
            description: 'Optional array of field names or association paths to retrieve. Use the describe_entity tool first to discover direct fields and association names, then build dot-notated association paths as needed. Each association path returns the shape of the describe_entity group its association is in: "one/embedded" and "many/embedded" associations are returned inline, "many/fetchMetadata" associations return {entityName, filter} to pass to list_entities instead of embedded entities.',
            items: self::FIELD_SCHEMA_ITEMS,
        )]
        ?array $fields = null,
    ): array {
        try {
            $definition = $this->getDefinition($entityName);
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }

        try {
            $this->assertSupportsDirectFetch($definition);
            $resolvedFields = $this->resolveFields($definition, $fields);
            $validationErrors = array_merge(
                $this->identifierNormalizer->getValidationErrors($definition, $id),
                $this->getFieldValidationErrors($definition, $resolvedFields),
            );
            if (count($validationErrors) > 0) {
                throw new ToolCallException(implode(' ', $validationErrors));
            }

            $fieldSelection = $this->createFieldSelection($definition, $resolvedFields);
            $criteriaFields = $this->addPrimaryKeyFields($definition, $fieldSelection['criteriaFields']);
            $context = $this->getEntityReadContext();

            $criteria = new Criteria([$this->identifierNormalizer->normalizeForCriteria($definition, $id)]);
            $criteria->addFields($criteriaFields);
            $this->validateReadAccess($definition, $criteria, $context);

            $repository = $this->definitionRegistry->getRepository($entityName);
            $result = $repository->search($criteria, $context);

            $entity = $result->first();
            if ($entity === null) {
                throw new ToolCallException(sprintf(
                    '%s with identifier %s not found',
                    $entityName,
                    is_array($id) ? Json::stringify($id) : $id,
                ));
            }

            return $this->serializeEntity(
                $entity,
                $fieldSelection['resultFields'],
                $fieldSelection['requestedAssociations'],
            );
        } catch (ToolCallException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }
    }
}
