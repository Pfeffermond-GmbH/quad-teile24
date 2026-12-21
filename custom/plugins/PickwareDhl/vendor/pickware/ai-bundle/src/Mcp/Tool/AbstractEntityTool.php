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

use JsonSerializable;
use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\EntityToolDefaultFieldsFactory;
use Pickware\AiBundle\Mcp\McpEntityDescription;
use Pickware\AiBundle\Mcp\McpEntityVisibility;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\DalBundle\CriteriaJsonSerializer;
use ReflectionClass;
use Shopware\Core\Checkout\Payment\PaymentMethodDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\SearchRequestException;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Runtime;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\SearchRanking;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Struct\Struct;
use Throwable;

abstract class AbstractEntityTool
{
    protected const DEFAULT_PAGE = 1;
    protected const DEFAULT_LIMIT = 25;
    protected const MAX_LIMIT = 100;
    private const MAX_COMPLETE_ENTITIES = 1000;

    // At a limit of 1 the DAL drops the GROUP BY a to-many filter or a search term needs, and 0 skips the query.
    // Shopware bug: https://github.com/shopware/shopware/issues/20974
    private const MIN_GROUPED_SEARCH_LIMIT = 2;
    private const UNIQUE_IDENTIFIER_FIELD = 'uniqueIdentifier';

    // Shopware 6.6 has no `Criteria::SCORE_FIELD` yet.
    private const RELEVANCE_SORTING_FIELD = '_score';

    // Shopware's `<entity>.partial_loaded` subscribers read these fields unselected and fail the read without them (#14395).
    private const FIELDS_REQUIRED_BY_PARTIAL_LOADED_SUBSCRIBERS = [
        PaymentMethodDefinition::ENTITY_NAME => ['handlerIdentifier'],
    ];
    protected const RESULT_MODE_SCHEMA_DESCRIPTION = 'How results are returned. "page" returns one explicit page '
        . 'for discovery, disambiguation, top-N or examples and is never a complete result set. "complete" returns '
        . 'every matching entity in a single result, or an explicit incomplete status when the bounded complete set '
        . 'cannot be delivered safely. "count" returns the exact number of matches and the query it counted, without '
        . 'entity data.';
    protected const RESULT_MODE_SCHEMA_ENUM = [
        'page',
        'complete',
        'count',
    ];
    protected const ASSOCIATION_RESULT_SHAPE_ONE_EMBEDDED = 'one/embedded';
    protected const ASSOCIATION_RESULT_SHAPE_MANY_EMBEDDED = 'many/embedded';
    protected const ASSOCIATION_RESULT_SHAPE_MANY_FETCH_METADATA = 'many/fetchMetadata';

    /**
     * Accessor parts that are not fields to offer: "extensions" addresses an extension, "translated"
     * the runtime field through which the DAL resolves a translation.
     */
    protected const NON_FIELD_ACCESSOR_PARTS = [
        'extensions',
        'translated',
    ];

    protected const FIELD_SCHEMA_ITEMS = [
        'type' => 'string',
        'description' => 'The entity field or association path to retrieve. The describe_entity group of the association decides what the path returns: "one/embedded" and "many/embedded" associations are returned inline, "many/fetchMetadata" associations return {entityName, filter} for a separate entity tool call. Along a nested path, the first to-many association decides.',
    ];

    /**
     * Recursive JSON schema for a single serialized DAL filter. The self-references rely on every
     * entity tool exposing its filters as an array parameter named "filter", so the schema is
     * mounted at "#/properties/filter/items" in the generated tool input schema.
     */
    protected const FILTER_SCHEMA_ITEMS = [
        'type' => 'object',
        'description' => 'A serialized DAL filter. Field filters (equals, not-equals, equalsAny, contains, prefix, suffix, range) target a single field; composite filters (not, multi) combine nested filters from "queries" recursively.',
        'properties' => [
            'type' => [
                'type' => 'string',
                'description' => 'The filter type',
                'enum' => [
                    'equals',
                    'not-equals',
                    'equalsAny',
                    'range',
                    'contains',
                    'prefix',
                    'suffix',
                    'not',
                    'multi',
                ],
            ],
            'field' => [
                'type' => 'string',
                'description' => 'The entity field to filter on. Required for every filter type except "not" and "multi". This is always top-level on the filter object, including for range filters. Address a translatable field by its own name, such as "name", never through the runtime "translated" accessor.',
            ],
            'value' => [
                'description' => 'The value to compare against. For "equalsAny" this is an array of values. For "range" filters, omit this and use "parameters" instead.',
            ],
            'parameters' => [
                'type' => 'object',
                'description' => 'Range comparison bounds. Use this only with type "range" and keep "field" top-level on the filter object, for example {"type":"range","field":"order.orderDate","parameters":{"gte":"2026-01-01T00:00:00.000Z"}}.',
                'properties' => [
                    'gte' => [
                        'description' => 'Matches values greater than or equal to this bound.',
                    ],
                    'lte' => [
                        'description' => 'Matches values less than or equal to this bound.',
                    ],
                    'gt' => [
                        'description' => 'Matches values greater than this bound.',
                    ],
                    'lt' => [
                        'description' => 'Matches values less than this bound.',
                    ],
                ],
            ],
            'operator' => [
                'type' => 'string',
                'description' => 'Logical operator combining the nested "queries" of a "not" or "multi" filter. Defaults to "and".',
                'enum' => [
                    'and',
                    'or',
                    'AND',
                    'OR',
                ],
            ],
            'queries' => [
                'type' => 'array',
                'description' => 'Nested filters combined by a "not" or "multi" filter. Each entry is itself a full DAL filter, so composite filters nest recursively.',
                'items' => [
                    '$ref' => '#/properties/filter/items',
                ],
            ],
        ],
        'required' => [
            'type',
        ],
        // Not "oneOf", which OpenAI rejects in tool parameters. The branches exclude each other through "type".
        'anyOf' => [
            [
                'properties' => [
                    'type' => [
                        'enum' => [
                            'not',
                            'multi',
                        ],
                    ],
                ],
                'required' => [
                    'queries',
                ],
            ],
            [
                'properties' => [
                    'type' => [
                        'const' => 'range',
                    ],
                ],
                'required' => [
                    'field',
                    'parameters',
                ],
            ],
            [
                'properties' => [
                    'type' => [
                        'enum' => [
                            'equals',
                            'not-equals',
                            'equalsAny',
                            'contains',
                            'prefix',
                            'suffix',
                        ],
                    ],
                ],
                'required' => [
                    'field',
                    'value',
                ],
            ],
        ],
    ];

    protected const SORT_SCHEMA_ITEMS = [
        'type' => 'object',
        'properties' => [
            'field' => [
                'type' => 'string',
                'description' => 'The entity field to sort by. Address a translatable field by its own name, such as "name", never through the runtime "translated" accessor.',
            ],
            'order' => [
                'type' => 'string',
                'description' => 'Sort direction',
                'enum' => [
                    'ASC',
                    'DESC',
                ],
            ],
        ],
        'required' => [
            'field',
            'order',
        ],
    ];

    public function __construct(
        protected readonly EntityToolDefaultFieldsFactory $defaultFieldsFactory,
        protected readonly ShopwareContextResolver $contextResolver,
        protected readonly DefinitionInstanceRegistry $definitionRegistry,
        protected readonly AclCriteriaValidator $aclCriteriaValidator,
        protected readonly CriteriaJsonSerializer $criteriaJsonSerializer,
        protected readonly EntityIdentifierNormalizer $identifierNormalizer,
        protected readonly FilterValueVocabulary $filterValueVocabulary,
    ) {}

    /**
     * @return EntityDefinition<Entity>
     */
    protected function getDefinition(string $entityName): EntityDefinition
    {
        $definition = $this->definitionRegistry->getByEntityName($entityName);
        if (McpEntityVisibility::isEntityHidden($definition)) {
            throw DataAbstractionLayerException::definitionNotFound($entityName);
        }

        return $definition;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string>|null $requestedFields
     * @return list<string>
     */
    protected function resolveFields(EntityDefinition $definition, ?array $requestedFields): array
    {
        if ($requestedFields === null || count($requestedFields) === 0) {
            return $this->defaultFieldsFactory->createDefaultFields($definition);
        }

        return array_values(array_unique(array_map(
            fn(string $fieldPath) => $this->normalizeFieldAccessor($definition, $fieldPath),
            $requestedFields,
        )));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fields
     * @return list<string>
     */
    protected function findInvalidFieldPaths(EntityDefinition $definition, array $fields): array
    {
        return array_values(array_filter(
            $fields,
            fn(string $fieldPath) => $this->isInvalidFieldPath($definition, $fieldPath),
        ));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fields
     * @return list<string>
     */
    protected function getFieldValidationErrors(EntityDefinition $definition, array $fields): array
    {
        $invalidFields = $this->findInvalidFieldPaths($definition, $fields);
        if (count($invalidFields) === 0) {
            return [];
        }

        return [
            sprintf(
                'Unknown field%s for %s: %s. Use describe_entity to inspect valid fields and associations.',
                count($invalidFields) === 1 ? '' : 's',
                $definition->getEntityName(),
                implode(', ', $invalidFields),
            ),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fields
     * @return list<string>
     */
    protected function addPrimaryKeyFields(EntityDefinition $definition, array $fields): array
    {
        $primaryKeyFields = array_map(
            static fn($field) => $field->getPropertyName(),
            $definition->getPrimaryKeys()->getElements(),
        );

        // Shopware's partial loading hydrates an associated entity without its primary key when the association
        // references another field, e.g. an inverse one-to-one association (#18301).
        foreach ($fields as $field) {
            $associationPath = [];
            foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $field) as $fieldPart) {
                if (!$fieldPart instanceof AssociationField) {
                    break;
                }

                $associationPath[] = $fieldPart->getPropertyName();
                $referenceDefinition = $fieldPart instanceof ManyToManyAssociationField ? $fieldPart->getToManyReferenceDefinition() : $fieldPart->getReferenceDefinition();
                foreach ($referenceDefinition->getPrimaryKeys() as $primaryKeyField) {
                    $primaryKeyFields[] = implode('.', [...$associationPath, $primaryKeyField->getPropertyName()]);
                }
            }
        }

        return array_values(array_unique([...$fields, ...$primaryKeyFields]));
    }

    /**
     * @param list<string> $resultFields
     * @param array<string, array{entityName: string, filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>}> $requestedAssociations
     * @return array<string, mixed>
     */
    protected function serializeEntity(Struct $entity, array $resultFields, array $requestedAssociations): array
    {
        $serializedEntity = array_map($this->serializeRecursively(...), $entity->jsonSerialize());

        if ($entity instanceof Entity) {
            unset($serializedEntity['_uniqueIdentifier']);
            $serializedEntity[self::UNIQUE_IDENTIFIER_FIELD] = $entity->getUniqueIdentifier();
        }

        $fullSerializedEntity = $serializedEntity;
        $serializedEntity = $this->projectSerializedEntityToRequestedFields($fullSerializedEntity, $resultFields);

        foreach ($requestedAssociations as $associationPath => $requestedAssociation) {
            $filters = [];
            foreach ($requestedAssociation['filters'] as $filter) {
                $filterValue = $this->getSerializedFieldValue($fullSerializedEntity, $filter['sourceField']);
                if ($filterValue === null && array_key_exists('fallbackValue', $filter)) {
                    $filterValue = $filter['fallbackValue'];
                }

                $filters[] = [
                    'type' => 'equals',
                    'field' => $filter['field'],
                    'value' => $filterValue,
                ];
            }

            $this->setSerializedAssociationFetchMetadata($serializedEntity, $associationPath, [
                'entityName' => $requestedAssociation['entityName'],
                'filter' => $filters,
            ]);
        }

        return $serializedEntity;
    }

    // jsonSerialize() leaves associations and extensions as entity objects, which the projection cannot descend into
    private function serializeRecursively(mixed $value): mixed
    {
        if ($value instanceof JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        return is_array($value) ? array_map($this->serializeRecursively(...), $value) : $value;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, mixed>>|null $filters
     * @param list<array{field: string, order: string}>|null $sortCriteria
     */
    protected function applyParsedFiltersAndSorting(
        EntityDefinition $definition,
        Criteria $criteria,
        ?array $filters,
        ?array $sortCriteria,
    ): void {
        $fieldTargets = [
            ...$this->collectFilterFieldTargets($filters ?? []),
            ...array_map(static fn(array $sortCriterion): string => $sortCriterion['field'], $sortCriteria ?? []),
        ];
        $this->assertNoHiddenFieldTargets($definition, $fieldTargets);
        $this->assertNoRuntimeFieldTargets($definition, $fieldTargets);
        $this->assertFilterValuesExist($definition, $filters ?? []);

        $criteriaPayload = [];

        if ($filters !== null) {
            $criteriaPayload['filter'] = array_map(
                fn(array $filter) => $this->normalizeFilter($definition, $filter),
                $filters,
            );
        }

        if ($sortCriteria !== null) {
            $criteriaPayload['sort'] = array_map(
                fn(array $sortCriterion) => $this->normalizeSortFieldAccessor($definition, $sortCriterion),
                $sortCriteria,
            );
        }

        if ($criteriaPayload === []) {
            return;
        }

        try {
            $parsedCriteria = $this->criteriaJsonSerializer->deserializeFromArray($criteriaPayload, $definition::class);
        } catch (SearchRequestException $e) {
            throw new ToolCallException($this->getSearchRequestErrorMessage($e), 0, $e);
        }

        $criteria->addFilter(...$parsedCriteria->getFilters());
        $criteria->addSorting(...$parsedCriteria->getSorting());
    }

    /**
     * @param list<string>|null $fields
     * @param list<array<string, mixed>>|null $filter
     * @param list<array{field: string, order: string}>|null $sort
     * @return array<string, mixed>
     */
    protected function executeEntitySearch(
        string $entityName,
        string $resultMode,
        ?array $fields,
        ?array $filter,
        ?array $sort,
        ?int $page,
        ?int $limit,
        ?string $term = null,
    ): array {
        try {
            $mode = EntityToolResultMode::tryFrom($resultMode);
            if ($mode === null) {
                throw new ToolCallException(sprintf(
                    'Unknown resultMode "%s". Use "page" for one explicit page, "complete" for the guaranteed '
                    . 'complete result set, or "count" for the exact number of matches.',
                    $resultMode,
                ));
            }

            $this->assertParametersMatchResultMode($mode, $fields, $sort, $page, $limit);

            $definition = $this->getDefinition($entityName);
            $this->assertSupportsDirectFetch($definition);
            $context = $this->getEntityReadContext();

            return match ($mode) {
                EntityToolResultMode::Page => $this->executePageSearch(
                    $definition,
                    $fields,
                    $filter,
                    $sort,
                    $page ?? self::DEFAULT_PAGE,
                    $limit ?? self::DEFAULT_LIMIT,
                    $term,
                    $context,
                ),
                EntityToolResultMode::Complete => $this->executeCompleteSearch(
                    $definition,
                    $fields,
                    $filter,
                    $sort,
                    $term,
                    $context,
                ),
                EntityToolResultMode::Count => $this->executeCountSearch($definition, $filter, $term, $context),
            };
        } catch (ToolCallException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }
    }

    /**
     * @param list<string>|null $fields
     * @param list<array{field: string, order: string}>|null $sort
     */
    private function assertParametersMatchResultMode(
        EntityToolResultMode $mode,
        ?array $fields,
        ?array $sort,
        ?int $page,
        ?int $limit,
    ): void {
        $unsupportedParameters = match ($mode) {
            EntityToolResultMode::Page => [],
            EntityToolResultMode::Complete => array_keys(array_filter([
                'page' => $page !== null,
                'limit' => $limit !== null,
            ])),
            EntityToolResultMode::Count => array_keys(array_filter([
                'fields' => $fields !== null,
                'sort' => $sort !== null,
                'page' => $page !== null,
                'limit' => $limit !== null,
            ])),
        };

        if ($unsupportedParameters === []) {
            return;
        }

        $modeHint = match ($mode) {
            EntityToolResultMode::Complete => 'resultMode "complete" always returns the entire matching result set.',
            default => 'resultMode "count" only returns the exact number of matches.',
        };

        throw new ToolCallException(sprintf(
            'The parameter%s %s %s not supported with resultMode "%s". %s',
            count($unsupportedParameters) === 1 ? '' : 's',
            implode(', ', array_map(static fn(string $parameter) => sprintf('"%s"', $parameter), $unsupportedParameters)),
            count($unsupportedParameters) === 1 ? 'is' : 'are',
            $mode->value,
            $modeHint,
        ));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string>|null $fields
     * @param list<array{type: string, field: string, value?: mixed, parameters?: array<string, mixed>}>|null $filter
     * @param list<array{field: string, order: string}>|null $sort
     * @return array<string, mixed>
     */
    private function executePageSearch(
        EntityDefinition $definition,
        ?array $fields,
        ?array $filter,
        ?array $sort,
        int $page,
        int $limit,
        ?string $term,
        Context $context,
    ): array {
        $page = max(self::DEFAULT_PAGE, $page);
        $limit = min(self::MAX_LIMIT, max(1, $limit));
        $fieldSelection = $this->createValidatedFieldSelection($definition, $fields);
        $criteria = $this->createSearchCriteria($definition, $filter, $sort, $term);

        $offset = ($page - 1) * $limit;

        $criteria->setLimit(max(self::MIN_GROUPED_SEARCH_LIMIT, $limit));
        $criteria->setOffset($offset);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_EXACT);
        $criteria->addFields($fieldSelection['criteriaFields']);
        $this->addRelevanceSortingForSearchTerm($definition, $criteria);
        $this->addPrimaryKeyTieBreakerSorting($definition, $criteria);

        $this->validateReadAccess($definition, $criteria, $context);

        $repository = $this->definitionRegistry->getRepository($definition->getEntityName());
        $result = $repository->search($criteria, $context);

        $pageElements = array_slice(array_values($result->getElements()), 0, $limit);
        $entities = array_map(
            fn(Struct $entity) => $this->serializeEntity(
                $entity,
                $fieldSelection['resultFields'],
                $fieldSelection['requestedAssociations'],
            ),
            $pageElements,
        );

        return [
            'status' => 'page',
            'total' => $result->getTotal(),
            'page' => $page,
            'limit' => $limit,
            'hasMoreResults' => (count($pageElements) + $offset) < $result->getTotal(),
            'entities' => $entities,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string>|null $fields
     * @param list<array{type: string, field: string, value?: mixed, parameters?: array<string, mixed>}>|null $filter
     * @param list<array{field: string, order: string}>|null $sort
     * @return array<string, mixed>
     */
    private function executeCompleteSearch(
        EntityDefinition $definition,
        ?array $fields,
        ?array $filter,
        ?array $sort,
        ?string $term,
        Context $context,
    ): array {
        $fieldSelection = $this->createValidatedFieldSelection($definition, $fields);
        $criteria = $this->createSearchCriteria($definition, $filter, $sort, $term);
        $criteria->addFields($fieldSelection['criteriaFields']);
        $criteria->setLimit(self::MAX_COMPLETE_ENTITIES);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_EXACT);
        $this->addPrimaryKeyTieBreakerSorting($definition, $criteria);
        $this->validateReadAccess($definition, $criteria, $context);

        $repository = $this->definitionRegistry->getRepository($definition->getEntityName());
        $result = $repository->search($criteria, $context);
        $total = $result->getTotal();

        if ($total > self::MAX_COMPLETE_ENTITIES) {
            if ($term === null) {
                return $this->createIncompleteResult(
                    reason: 'result_too_large',
                    total: $total,
                    suggestion: sprintf(
                        'The %d matching entities exceed the complete-result limit of %d. Narrow the filters, or use resultMode "count" when only the number of matches is needed.',
                        $total,
                        self::MAX_COMPLETE_ENTITIES,
                    ),
                );
            }

            return $this->createIncompleteResult(
                reason: 'needs_refinement',
                total: $total,
                suggestion: sprintf(
                    'The fuzzy search matches %d entities, which exceeds the complete-result limit of %d. Inspect candidates with resultMode "page" first, then re-query with exact identifiers or filters.',
                    $total,
                    self::MAX_COMPLETE_ENTITIES,
                ),
            );
        }

        $entities = array_map(
            fn(Struct $entity) => $this->serializeEntity(
                $entity,
                $fieldSelection['resultFields'],
                $fieldSelection['requestedAssociations'],
            ),
            array_values($result->getElements()),
        );

        return [
            'status' => 'complete',
            'total' => count($entities),
            'hasMoreResults' => false,
            'entities' => $entities,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array{type: string, field: string, value?: mixed, parameters?: array<string, mixed>}>|null $filter
     * @return array<string, mixed>
     */
    private function executeCountSearch(
        EntityDefinition $definition,
        ?array $filter,
        ?string $term,
        Context $context,
    ): array {
        $criteria = $this->createSearchCriteria($definition, $filter, null, $term);
        $criteria->setLimit(self::MIN_GROUPED_SEARCH_LIMIT);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_EXACT);
        $this->validateReadAccess($definition, $criteria, $context);

        $repository = $this->definitionRegistry->getRepository($definition->getEntityName());

        // Echo what was counted: a bare number cannot be tied back to the query that produced it.
        return [
            'status' => 'complete',
            'entityName' => $definition->getEntityName(),
            ...($filter === null ? [] : ['filter' => $filter]),
            ...($term === null ? [] : ['term' => $term]),
            'count' => $repository->searchIds($criteria, $context)->getTotal(),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array{type: string, field: string, value?: mixed, parameters?: array<string, mixed>}>|null $filter
     * @param list<array{field: string, order: string}>|null $sort
     */
    private function createSearchCriteria(
        EntityDefinition $definition,
        ?array $filter,
        ?array $sort,
        ?string $term,
    ): Criteria {
        $criteria = new Criteria();

        if ($term !== null) {
            $criteria->setTerm($term);
            // Allows the search to be executed via Elasticsearch when the entity is indexed there. Falls back to
            // MySQL otherwise.
            $criteria->addState(Criteria::STATE_ELASTICSEARCH_AWARE);
        }

        $this->applyParsedFiltersAndSorting($definition, $criteria, $filter, $sort);

        return $criteria;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string>|null $fields
     * @return array{
     *     criteriaFields: list<string>,
     *     resultFields: list<string>,
     *     requestedAssociations: array<string, array{
     *         entityName: string,
     *         filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>
     *     }>
     * }
     */
    private function createValidatedFieldSelection(EntityDefinition $definition, ?array $fields): array
    {
        $resolvedFields = $this->resolveFields($definition, $fields);
        $validationErrors = $this->getFieldValidationErrors($definition, $resolvedFields);
        if (count($validationErrors) > 0) {
            throw new ToolCallException(implode(' ', $validationErrors));
        }

        $fieldSelection = $this->createFieldSelection($definition, $resolvedFields);
        $fieldSelection['criteriaFields'] = $this->addPrimaryKeyFields($definition, $fieldSelection['criteriaFields']);

        return $fieldSelection;
    }

    /**
     * The DAL appends its own relevance sorting after every given sorting, so the tie-breaker would outrank relevance.
     * An entity without the fields Shopware's `EntityScoreQueryBuilder` searches selects no `_score`, and Shopware 6.6
     * still orders by it.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function addRelevanceSortingForSearchTerm(EntityDefinition $definition, Criteria $criteria): void
    {
        if ($criteria->getTerm() === null || $criteria->getSorting() !== []) {
            return;
        }

        $fields = $definition->getFields();
        $hasScoredFields = $fields->filterByFlag(SearchRanking::class)->count() > 0
            || $fields->filterInstance(TranslatedField::class)->count() > 0
            || $fields->filterInstance(StringField::class)->count() > 0;
        if (!$hasScoredFields) {
            return;
        }

        $criteria->addSorting(new FieldSorting(self::RELEVANCE_SORTING_FIELD, FieldSorting::DESCENDING));
    }

    /**
     * Guarantees a deterministic order of a search result, even when the requested sorting is not unique.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function addPrimaryKeyTieBreakerSorting(EntityDefinition $definition, Criteria $criteria): void
    {
        $sortedFields = array_map(
            static fn(FieldSorting $sorting): string => $sorting->getField(),
            $criteria->getSorting(),
        );

        foreach ($this->identifierNormalizer->getPrimaryKeyFieldNames($definition, includeVersionFields: false) as $primaryKeyFieldName) {
            if (!in_array($primaryKeyFieldName, $sortedFields, true)) {
                $criteria->addSorting(new FieldSorting($primaryKeyFieldName, FieldSorting::ASCENDING));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function createIncompleteResult(string $reason, int $total, string $suggestion): array
    {
        return [
            'status' => 'incomplete',
            'reason' => $reason,
            'total' => $total,
            'suggestion' => $suggestion,
        ];
    }

    protected function getEntityReadContext(): Context
    {
        $context = Context::createFrom($this->contextResolver->getContext());
        $context->setConsiderInheritance(true);

        return $context;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @throws ToolCallException
     */
    protected function validateReadAccess(EntityDefinition $definition, Criteria $criteria, Context $context): void
    {
        $this->addRequestedFieldAssociationsToCriteria($definition, $criteria);

        $missingPrivileges = $this->aclCriteriaValidator->validate($definition->getEntityName(), $criteria, $context);
        if ($missingPrivileges !== []) {
            throw new ToolCallException(ApiException::missingPrivileges($missingPrivileges)->getMessage());
        }
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @throws ToolCallException
     */
    protected function assertSupportsDirectFetch(EntityDefinition $definition): void
    {
        if ($this->supportsDirectFetch($definition)) {
            return;
        }

        throw new ToolCallException(sprintf(
            '%s cannot be fetched directly with MCP entity tools. Use describe_entity to inspect related entities and fetch this entity through an association instead.',
            $definition->getEntityName(),
        ));
    }

    /**
     * @param array<string, mixed> $serializedEntity
     * @param list<string> $fields
     * @return array<string, mixed>
     */
    private function projectSerializedEntityToRequestedFields(array $serializedEntity, array $fields): array
    {
        $grouped = [];
        foreach ($fields as $field) {
            $parts = explode('.', $field, 2);
            $topLevelKey = $parts[0];

            if (!$this->hasSerializedFieldValue($serializedEntity, $topLevelKey)) {
                continue;
            }

            if (isset($parts[1])) {
                $grouped[$topLevelKey][] = $parts[1];
            } else {
                $grouped[$topLevelKey] ??= null;
            }
        }

        $filtered = [];
        foreach ($grouped as $key => $nestedFields) {
            $value = $this->getSerializedFieldValue($serializedEntity, $key);

            if ($nestedFields === null || !is_array($value)) {
                $filtered[$key] = $value;

                continue;
            }

            if (array_is_list($value)) {
                $filtered[$key] = array_map(
                    fn(mixed $item) => is_array($item) ? $this->projectSerializedEntityToRequestedFields($item, $nestedFields) : $item,
                    $value,
                );
            } else {
                $filtered[$key] = $this->projectSerializedEntityToRequestedFields($value, $nestedFields);
            }
        }

        // Always include Shopware's generic unique identifier so the entity remains identifiable.
        if (array_key_exists('id', $serializedEntity)) {
            $filtered['id'] = $serializedEntity['id'];
        }
        if (array_key_exists(self::UNIQUE_IDENTIFIER_FIELD, $serializedEntity)) {
            $filtered[self::UNIQUE_IDENTIFIER_FIELD] = $serializedEntity[self::UNIQUE_IDENTIFIER_FIELD];
        }

        return $filtered;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fields
     * @return array{
     *     criteriaFields: list<string>,
     *     resultFields: list<string>,
     *     requestedAssociations: array<string, array{
     *         entityName: string,
     *         filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>
     *     }>
     * }
     */
    protected function createFieldSelection(EntityDefinition $definition, array $fields): array
    {
        $criteriaFields = [];
        $resultFields = [];
        $requestedAssociations = [];

        foreach ($fields as $field) {
            $requestedAssociation = $this->createRequestedAssociation($definition, $field);
            if ($requestedAssociation === null) {
                $criteriaFields[] = $field;
                $resultFields[] = $field;

                continue;
            }

            foreach ($requestedAssociation['filters'] as $filter) {
                $criteriaFields[] = $filter['sourceField'];
            }

            if (str_contains($requestedAssociation['associationPath'], '.')) {
                $resultFields[] = $requestedAssociation['filters'][0]['sourceField'];
            }

            $requestedAssociations[$requestedAssociation['associationPath']] = [
                'entityName' => $requestedAssociation['entityName'],
                'filters' => $requestedAssociation['filters'],
            ];
        }

        return [
            'criteriaFields' => $this->addFieldsRequiredByPartialLoadedSubscribers($definition, $criteriaFields),
            'resultFields' => array_values(array_unique($resultFields)),
            'requestedAssociations' => $requestedAssociations,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $criteriaFields
     * @return list<string>
     */
    private function addFieldsRequiredByPartialLoadedSubscribers(EntityDefinition $definition, array $criteriaFields): array
    {
        $requiredFields = self::FIELDS_REQUIRED_BY_PARTIAL_LOADED_SUBSCRIBERS[$definition->getEntityName()] ?? [];

        foreach ($criteriaFields as $criteriaField) {
            $associationPath = [];
            foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $criteriaField) as $field) {
                if (!$field instanceof AssociationField) {
                    break;
                }

                $associationPath[] = $field->getPropertyName();
                $referenceDefinition = $field instanceof ManyToManyAssociationField ? $field->getToManyReferenceDefinition() : $field->getReferenceDefinition();
                foreach (self::FIELDS_REQUIRED_BY_PARTIAL_LOADED_SUBSCRIBERS[$referenceDefinition->getEntityName()] ?? [] as $requiredField) {
                    $requiredFields[] = implode('.', [...$associationPath, $requiredField]);
                }
            }
        }

        return array_values(array_unique([...$criteriaFields, ...$requiredFields]));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return array{
     *     associationPath: string,
     *     entityName: string,
     *     filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>
     * }|null
     */
    private function createRequestedAssociation(EntityDefinition $definition, string $field): ?array
    {
        $parentPathParts = [];
        $currentDefinition = $definition;

        foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $field) as $fieldPart) {
            if ($fieldPart instanceof OneToManyAssociationField || $fieldPart instanceof ManyToManyAssociationField) {
                if (!$this->fetchesToManyAssociationSeparately($fieldPart)) {
                    return null;
                }

                $associationFetch = $this->createAssociationFetch($currentDefinition, $fieldPart);
                $associationPath = implode('.', [...$parentPathParts, $fieldPart->getPropertyName()]);

                if ($parentPathParts !== []) {
                    $parentPath = implode('.', $parentPathParts);
                    $associationFetch['filters'] = array_map(
                        static fn(array $filter): array => [
                            ...$filter,
                            'sourceField' => sprintf('%s.%s', $parentPath, $filter['sourceField']),
                        ],
                        $associationFetch['filters'],
                    );
                }

                return [
                    'associationPath' => $associationPath,
                    ...$associationFetch,
                ];
            }

            if (!$fieldPart instanceof AssociationField) {
                return null;
            }

            $parentPathParts[] = $fieldPart->getPropertyName();
            $currentDefinition = $fieldPart->getReferenceDefinition();
        }

        return null;
    }

    /**
     * Describes the shape that requesting the association, or a field path through it, returns in the entity
     * tool results, together with the entity that shape carries.
     *
     * @param EntityDefinition<Entity> $definition
     * @return array{resultShape: self::ASSOCIATION_RESULT_SHAPE_*, entityName: string}
     */
    protected function describeAssociationResultShape(EntityDefinition $definition, AssociationField $field): array
    {
        if (!$field instanceof OneToManyAssociationField && !$field instanceof ManyToManyAssociationField) {
            return [
                'resultShape' => self::ASSOCIATION_RESULT_SHAPE_ONE_EMBEDDED,
                'entityName' => $field->getReferenceDefinition()->getEntityName(),
            ];
        }

        if ($this->fetchesToManyAssociationSeparately($field)) {
            return [
                'resultShape' => self::ASSOCIATION_RESULT_SHAPE_MANY_FETCH_METADATA,
                'entityName' => $this->createAssociationFetch($definition, $field)['entityName'],
            ];
        }

        return [
            'resultShape' => self::ASSOCIATION_RESULT_SHAPE_MANY_EMBEDDED,
            'entityName' => $this->getToManyTargetDefinition($field)->getEntityName(),
        ];
    }

    private function fetchesToManyAssociationSeparately(OneToManyAssociationField|ManyToManyAssociationField $field): bool
    {
        return $this->supportsDirectFetch($this->getToManyTargetDefinition($field));
    }

    /**
     * @return EntityDefinition<Entity>
     */
    private function getToManyTargetDefinition(OneToManyAssociationField|ManyToManyAssociationField $field): EntityDefinition
    {
        if ($field instanceof ManyToManyAssociationField) {
            return $field->getToManyReferenceDefinition();
        }

        return $field->getReferenceDefinition();
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return array{entityName: string, filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>}
     */
    private function createAssociationFetch(
        EntityDefinition $definition,
        OneToManyAssociationField|ManyToManyAssociationField $field,
    ): array {
        if ($field instanceof ManyToManyAssociationField) {
            return $this->createManyToManyAssociationFetch($definition, $field);
        }

        $referenceDefinition = $field->getReferenceDefinition();
        $filters = [
            [
                'field' => $this->getFieldPropertyName($referenceDefinition, $field->getReferenceField()),
                'sourceField' => $this->getFieldPropertyName($definition, $field->getLocalField()),
            ],
        ];
        $versionFilter = $this->isCopiedIntoEachVersion($field) ? $this->createReferenceVersionFilter(
            $definition,
            $referenceDefinition,
            $field->getReferenceField(),
        ) : null;
        if ($versionFilter !== null) {
            $filters[] = $versionFilter;
        }

        return [
            'entityName' => $referenceDefinition->getEntityName(),
            'filters' => $filters,
        ];
    }

    // Mirrors VersionManager: other children (e.g. order documents) keep referencing the version they were created for
    private function isCopiedIntoEachVersion(OneToManyAssociationField $field): bool
    {
        $cascadeDeleteFlag = $field->getFlag(CascadeDelete::class);

        return $cascadeDeleteFlag instanceof CascadeDelete && $cascadeDeleteFlag->isCloneRelevant();
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return array{entityName: string, filters: list<array{field: string, sourceField: string, fallbackValue?: mixed}>}
     */
    private function createManyToManyAssociationFetch(
        EntityDefinition $definition,
        ManyToManyAssociationField $field,
    ): array {
        $referenceDefinition = $field->getToManyReferenceDefinition();
        $sourceField = $this->getFieldPropertyName($definition, $field->getLocalField());
        $inverseAssociationName = $this->findInverseManyToManyAssociationName($definition, $field, $referenceDefinition);
        $mappingDefinition = $field->getMappingDefinition();
        $mappingVersionFilter = $this->createReferenceVersionFilter(
            $definition,
            $mappingDefinition,
            $field->getMappingLocalColumn(),
        );

        if ($inverseAssociationName !== null) {
            $filters = [
                [
                    'field' => sprintf('%s.%s', $inverseAssociationName, $sourceField),
                    'sourceField' => $sourceField,
                ],
            ];
            if ($mappingVersionFilter !== null) {
                $filters[] = [
                    'field' => sprintf('%s.%s', $inverseAssociationName, $mappingVersionFilter['sourceField']),
                    'sourceField' => $mappingVersionFilter['sourceField'],
                    'fallbackValue' => $mappingVersionFilter['fallbackValue'],
                ];
            }

            return [
                'entityName' => $referenceDefinition->getEntityName(),
                'filters' => $filters,
            ];
        }

        $filters = [
            [
                'field' => $this->getFieldPropertyName($mappingDefinition, $field->getMappingLocalColumn()),
                'sourceField' => $sourceField,
            ],
        ];
        if ($mappingVersionFilter !== null) {
            $filters[] = $mappingVersionFilter;
        }

        return [
            'entityName' => $mappingDefinition->getEntityName(),
            'filters' => $filters,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $sourceDefinition
     * @param EntityDefinition<Entity> $referenceDefinition
     * @return array{field: string, sourceField: string, fallbackValue: string}|null
     */
    private function createReferenceVersionFilter(
        EntityDefinition $sourceDefinition,
        EntityDefinition $referenceDefinition,
        string $referenceStorageField,
    ): ?array {
        $sourceVersionField = $this->getVersionField($sourceDefinition);
        if ($sourceVersionField === null) {
            return null;
        }

        $referenceVersionField = $this->getReferenceVersionField(
            $referenceDefinition,
            $sourceDefinition,
            $referenceStorageField,
        );
        if ($referenceVersionField === null) {
            return null;
        }

        return [
            'field' => $referenceVersionField->getPropertyName(),
            'sourceField' => $sourceVersionField->getPropertyName(),
            'fallbackValue' => Defaults::LIVE_VERSION,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function getVersionField(EntityDefinition $definition): ?VersionField
    {
        foreach ($definition->getFields() as $field) {
            if ($field instanceof VersionField) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param EntityDefinition<Entity> $versionReferenceDefinition
     */
    private function getReferenceVersionField(
        EntityDefinition $definition,
        EntityDefinition $versionReferenceDefinition,
        string $referenceStorageField,
    ): ?ReferenceVersionField {
        $expectedStorageName = $this->getReferenceVersionStorageName($referenceStorageField);
        if ($expectedStorageName === null) {
            return null;
        }

        $field = $definition->getFields()->getByStorageName($expectedStorageName);
        if (!$field instanceof ReferenceVersionField) {
            return null;
        }

        if ($field->getVersionReferenceDefinition()->getEntityName() !== $versionReferenceDefinition->getEntityName()) {
            return null;
        }

        return $field;
    }

    private function getReferenceVersionStorageName(string $referenceStorageField): ?string
    {
        if (!str_ends_with($referenceStorageField, '_id')) {
            return null;
        }

        return mb_substr($referenceStorageField, 0, -3) . '_version_id';
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param EntityDefinition<Entity> $referenceDefinition
     */
    private function findInverseManyToManyAssociationName(
        EntityDefinition $definition,
        ManyToManyAssociationField $field,
        EntityDefinition $referenceDefinition,
    ): ?string {
        foreach ($referenceDefinition->getFields() as $referenceField) {
            if (!$referenceField instanceof ManyToManyAssociationField) {
                continue;
            }

            if ($referenceField->getToManyReferenceDefinition()->getEntityName() !== $definition->getEntityName()) {
                continue;
            }

            if ($referenceField->getMappingDefinition()->getEntityName() !== $field->getMappingDefinition()->getEntityName()) {
                continue;
            }

            if ($referenceField->getMappingLocalColumn() !== $field->getMappingReferenceColumn()) {
                continue;
            }

            if ($referenceField->getMappingReferenceColumn() !== $field->getMappingLocalColumn()) {
                continue;
            }

            return $referenceField->getPropertyName();
        }

        return null;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function getFieldPropertyName(EntityDefinition $definition, string $fieldName): string
    {
        $field = $definition->getFields()->get($fieldName) ?? $definition->getFields()->getByStorageName($fieldName);

        return $field?->getPropertyName() ?? $fieldName;
    }

    /**
     * Shopware keeps loaded entity extensions in the "extensions" payload even when the mirrored top-level
     * property remains null. Prefer the loaded extension data so requested extension associations are returned.
     *
     * @param array<string, mixed> $serializedEntity
     */
    private function hasSerializedFieldValue(array $serializedEntity, string $fieldName): bool
    {
        if (array_key_exists($fieldName, $serializedEntity)) {
            return true;
        }

        if (
            is_array($serializedEntity['translated'] ?? null)
            && array_key_exists($fieldName, $serializedEntity['translated'])
        ) {
            return true;
        }

        return is_array($serializedEntity['extensions'] ?? null)
            && array_key_exists($fieldName, $serializedEntity['extensions']);
    }

    /**
     * @param array<string, mixed> $serializedEntity
     */
    private function getSerializedFieldValue(array $serializedEntity, string $fieldName): mixed
    {
        if (str_contains($fieldName, '.')) {
            $fieldPathParts = explode('.', $fieldName);
            $value = $serializedEntity;
            foreach ($fieldPathParts as $fieldPathPart) {
                if (!is_array($value)) {
                    return null;
                }

                $value = $this->getSerializedFieldValue($value, $fieldPathPart);
            }

            return $value;
        }

        if (array_key_exists($fieldName, $serializedEntity) && $serializedEntity[$fieldName] !== null) {
            return $serializedEntity[$fieldName];
        }

        // A translatable field holds null wherever the value is inherited; "translated" carries the resolved one.
        if (
            is_array($serializedEntity['translated'] ?? null)
            && ($serializedEntity['translated'][$fieldName] ?? null) !== null
        ) {
            return $serializedEntity['translated'][$fieldName];
        }

        if (
            is_array($serializedEntity['extensions'] ?? null)
            && array_key_exists($fieldName, $serializedEntity['extensions'])
        ) {
            return $serializedEntity['extensions'][$fieldName];
        }

        return $serializedEntity[$fieldName] ?? null;
    }

    /**
     * @param array<string, mixed> $serializedEntity
     * @param array<string, mixed> $metadata
     */
    private function setSerializedAssociationFetchMetadata(array &$serializedEntity, string $associationPath, array $metadata): void
    {
        $associationPathParts = explode('.', $associationPath, 2);
        if (!isset($associationPathParts[1])) {
            $serializedEntity[$associationPathParts[0]] = $metadata;

            return;
        }

        if (!isset($serializedEntity[$associationPathParts[0]]) || !is_array($serializedEntity[$associationPathParts[0]])) {
            $serializedEntity[$associationPathParts[0]] = [];
        }

        $this->setSerializedAssociationFetchMetadata(
            $serializedEntity[$associationPathParts[0]],
            $associationPathParts[1],
            $metadata,
        );
    }

    /**
     * Normalizes a serialized DAL filter recursively: field accessors are normalized on every
     * level of the filter tree (composite filters like "not" and "multi" have no top-level field),
     * and the non-native "not-equals" type is rewritten to the native not(equals) form.
     *
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     */
    private function normalizeFilter(EntityDefinition $definition, array $filter): array
    {
        if (isset($filter['queries']) && is_array($filter['queries'])) {
            $filter['queries'] = array_map(
                fn(array $query) => $this->normalizeFilter($definition, $query),
                array_values(array_filter($filter['queries'], 'is_array')),
            );
        }

        if (isset($filter['field']) && is_string($filter['field'])) {
            $filter['field'] = $this->normalizeFieldAccessor($definition, $filter['field']);
        }

        if (($filter['type'] ?? '') !== 'not-equals') {
            return $filter;
        }

        $equalsFilter = [
            'type' => 'equals',
            'field' => $filter['field'] ?? '',
        ];

        if (array_key_exists('value', $filter)) {
            $equalsFilter['value'] = $filter['value'];
        }

        return [
            'type' => 'not',
            'operator' => 'AND',
            'queries' => [$equalsFilter],
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array{field: string, order: string} $sortCriterion
     * @return array{field: string, order: string}
     */
    private function normalizeSortFieldAccessor(EntityDefinition $definition, array $sortCriterion): array
    {
        $sortCriterion['field'] = $this->normalizeFieldAccessor($definition, $sortCriterion['field']);

        return $sortCriterion;
    }

    private function getSearchRequestErrorMessage(SearchRequestException $exception): string
    {
        foreach ($exception->getErrors() as $error) {
            if (isset($error['detail']) && is_string($error['detail']) && $error['detail'] !== '') {
                return $error['detail'];
            }
        }

        return $exception->getMessage();
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function isInvalidFieldPath(EntityDefinition $definition, string $fieldPath): bool
    {
        $normalizedFieldPathParts = $this->getNormalizedFieldAccessorParts($definition, $fieldPath);
        if (count($normalizedFieldPathParts) === 0) {
            return true;
        }

        if ($this->pathTraversesHiddenField($definition, $fieldPath)) {
            return true;
        }

        $normalizedFieldPath = implode('.', $normalizedFieldPathParts);

        return count(EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $normalizedFieldPath)) !== count($normalizedFieldPathParts);
    }

    /**
     * Hidden fields (see {@see McpEntityVisibility::isFieldHidden()}) are treated as if they did not
     * exist: they must never be selected, embedded, filtered, or sorted on. Any field part along the
     * accessor being hidden makes the whole path off-limits.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function pathTraversesHiddenField(EntityDefinition $definition, string $fieldPath): bool
    {
        $normalizedFieldPath = $this->normalizeFieldAccessor($definition, $fieldPath);

        $owningDefinition = $definition;
        foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $normalizedFieldPath) as $field) {
            if (McpEntityVisibility::isFieldHidden($owningDefinition, $field)) {
                return true;
            }

            if ($field instanceof AssociationField) {
                $owningDefinition = McpEntityVisibility::getTargetDefinition($field);
            }
        }

        return false;
    }

    /**
     * Collects the field accessors targeted anywhere in a serialized DAL filter tree. Composite
     * filters like "not" and "multi" have no top-level field; their nested queries are traversed
     * recursively instead.
     *
     * @param list<array<string, mixed>> $filters
     * @return list<string>
     */
    private function collectFilterFieldTargets(array $filters): array
    {
        $fieldTargets = [];
        foreach ($filters as $filter) {
            if (isset($filter['field']) && is_string($filter['field'])) {
                $fieldTargets[] = $filter['field'];
            }

            if (isset($filter['queries']) && is_array($filter['queries'])) {
                $fieldTargets = [
                    ...$fieldTargets,
                    ...$this->collectFilterFieldTargets(array_values(array_filter($filter['queries'], 'is_array'))),
                ];
            }
        }

        return $fieldTargets;
    }

    /**
     * A value that names nothing the shop has would match no row, so the caller would read a
     * misspelled state or enum as a legitimate zero.
     *
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, mixed>> $filters
     */
    private function assertFilterValuesExist(EntityDefinition $definition, array $filters): void
    {
        $context = $this->getEntityReadContext();
        foreach ($this->collectFilterValueTargets($filters) as $fieldPath => $values) {
            if ($values === []) {
                continue;
            }

            $allowedValues = $this->filterValueVocabulary->findAllowedValues(
                $definition,
                $this->normalizeFieldAccessor($definition, $fieldPath),
                $context,
            );
            if ($allowedValues === null) {
                continue;
            }

            // Compared without case: the columns these values are matched against are collated
            // case-insensitively, so a differently cased spelling names an existing value.
            $comparableAllowedValues = array_map(mb_strtolower(...), $allowedValues);
            $unknownValues = array_values(array_unique(array_filter(
                $values,
                static fn(string $value): bool => !in_array(mb_strtolower($value), $comparableAllowedValues, true),
            )));
            if ($unknownValues === []) {
                continue;
            }

            throw new ToolCallException(sprintf(
                "Unknown value%s for %s: '%s'. Valid values are '%s'.",
                count($unknownValues) === 1 ? '' : 's',
                $fieldPath,
                implode("', '", $unknownValues),
                implode("', '", $allowedValues),
            ));
        }
    }

    /**
     * Only exact comparisons are collected: a partial match such as "contains" may legitimately name
     * no value of the vocabulary.
     *
     * @param list<array<string, mixed>> $filters
     * @return array<string, list<string>>
     */
    private function collectFilterValueTargets(array $filters): array
    {
        $valuesByFieldPath = [];
        foreach ($filters as $filter) {
            if (isset($filter['queries']) && is_array($filter['queries'])) {
                foreach ($this->collectFilterValueTargets(array_values(array_filter($filter['queries'], 'is_array'))) as $fieldPath => $values) {
                    $valuesByFieldPath[$fieldPath] = [
                        ...($valuesByFieldPath[$fieldPath] ?? []),
                        ...$values,
                    ];
                }
            }

            if (
                !isset($filter['field']) || !is_string($filter['field'])
                || !in_array($filter['type'] ?? '', ['equals', 'not-equals', 'equalsAny'], true)
            ) {
                continue;
            }

            $valuesByFieldPath[$filter['field']] = [
                ...($valuesByFieldPath[$filter['field']] ?? []),
                ...$this->readComparedValues($filter),
            ];
        }

        return $valuesByFieldPath;
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<string>
     */
    private function readComparedValues(array $filter): array
    {
        $value = $filter['value'] ?? null;
        // The DAL accepts the values of an "equalsAny" filter as one pipe-delimited string too.
        if (($filter['type'] ?? '') === 'equalsAny' && is_string($value)) {
            return array_values(array_filter(explode('|', $value)));
        }

        return array_values(array_filter(is_array($value) ? $value : [$value], 'is_string'));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fieldPaths
     */
    private function assertNoHiddenFieldTargets(EntityDefinition $definition, array $fieldPaths): void
    {
        $hiddenFieldPaths = array_values(array_unique(array_filter(
            $fieldPaths,
            fn(string $fieldPath): bool => $fieldPath !== '' && $this->pathTraversesHiddenField($definition, $fieldPath),
        )));

        if ($hiddenFieldPaths === []) {
            return;
        }

        throw new ToolCallException(sprintf(
            'Unknown field%s for %s: %s. Use describe_entity to inspect valid fields and associations.',
            count($hiddenFieldPaths) === 1 ? '' : 's',
            $definition->getEntityName(),
            implode(', ', $hiddenFieldPaths),
        ));
    }

    /**
     * Rejected here rather than by the DAL so the model gets a message it can act on.
     *
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $fieldPaths
     */
    private function assertNoRuntimeFieldTargets(EntityDefinition $definition, array $fieldPaths): void
    {
        $runtimeFieldPaths = array_values(array_unique(array_filter(
            $fieldPaths,
            fn(string $fieldPath): bool => $fieldPath !== '' && $this->pathTraversesRuntimeField($definition, $fieldPath),
        )));

        if ($runtimeFieldPaths === []) {
            return;
        }

        throw new ToolCallException(sprintf(
            'Cannot filter or sort %s by fields that are computed at runtime: %s. Use describe_entity to inspect the fields that can be filtered and sorted on.',
            $definition->getEntityName(),
            implode(', ', $runtimeFieldPaths),
        ));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function pathTraversesRuntimeField(EntityDefinition $definition, string $fieldPath): bool
    {
        $normalizedFieldPath = $this->normalizeFieldAccessor($definition, $fieldPath);

        foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $normalizedFieldPath) as $field) {
            if ($field->is(Runtime::class)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function normalizeFieldAccessor(EntityDefinition $definition, string $fieldPath): string
    {
        $normalizedFieldPathParts = $this->getNormalizedFieldAccessorParts($definition, $fieldPath);
        if (count($normalizedFieldPathParts) === 0) {
            return $fieldPath;
        }

        return implode('.', $normalizedFieldPathParts);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getNormalizedFieldAccessorParts(EntityDefinition $definition, string $fieldPath): array
    {
        $fieldPathParts = array_values(array_filter(explode('.', $fieldPath), static fn(string $fieldPathPart) => $fieldPathPart !== ''));
        if ($fieldPathParts !== [] && $fieldPathParts[0] === $definition->getEntityName()) {
            array_shift($fieldPathParts);
        }

        // "extensions" only addresses where a field lives, unlike "translated", which names the
        // runtime field itself and is answered with an error rather than rewritten.
        return array_values(array_filter(
            $fieldPathParts,
            static fn(string $fieldPathPart) => $fieldPathPart !== 'extensions',
        ));
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function supportsDirectFetch(EntityDefinition $definition): bool
    {
        $attributes = (new ReflectionClass($definition))->getAttributes(McpEntityDescription::class);
        if ($attributes === []) {
            return true;
        }

        return $attributes[0]->newInstance()->supportsDirectFetch;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function addRequestedFieldAssociationsToCriteria(EntityDefinition $definition, Criteria $criteria): void
    {
        foreach ($this->getRequestedFieldAccessorsWithRuntimeDependencies($definition, $criteria) as $fieldAccessor) {
            $associationPath = EntityDefinitionQueryHelper::getAssociationPath($fieldAccessor, $definition);
            if ($associationPath === null) {
                continue;
            }

            $criteria->addAssociation($associationPath);
        }
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getRequestedFieldAccessorsWithRuntimeDependencies(EntityDefinition $definition, Criteria $criteria): array
    {
        $fieldAccessors = $criteria->getFields();

        foreach ($criteria->getFields() as $fieldAccessor) {
            $resolvedFields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $fieldAccessor);
            if ($resolvedFields === []) {
                continue;
            }

            $associationPath = [];
            foreach ($resolvedFields as $field) {
                $runtimeFlag = $field->getFlag(Runtime::class);
                if ($runtimeFlag instanceof Runtime) {
                    foreach ($runtimeFlag->getDepends() as $dependencyAccessor) {
                        $fieldAccessors[] = implode('.', [...$associationPath, $dependencyAccessor]);
                    }
                }

                if (!$field instanceof AssociationField) {
                    continue;
                }

                $associationPath[] = $field->getPropertyName();
            }
        }

        return array_values(array_unique($fieldAccessors));
    }
}
