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

use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\EntityToolDefaultFieldsFactory;
use Pickware\AiBundle\Mcp\McpEntityVisibility;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\AiBundle\Mcp\VirtualAssociationFilterResolver;
use Pickware\DalBundle\CriteriaJsonSerializer;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Runtime;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Throwable;

#[McpToolNotDeferred]
#[McpTool(
    name: 'aggregate_entities',
    title: 'Aggregate entities',
    description: 'Counts distinct root entities and sums their numeric fields without downloading records: totals, grouped counts or sums, top-N rankings, day/hour/month/year series or overlapping segment matrices. Returns buckets {keys: string[], count, sums?}, exact totalBuckets and truncated. Each root counts once per cell and adds its sum field values once per cell; overlapping/multi-valued cells need not add up to the total. To sum child records, such as the quantity sold per product, use the child entity (order_line_item) as root and filter its parent through to-one paths (order.orderDateTime). Amounts are in each record\'s own currency, so group them by currency (order.currency.isoCode) unless the shop has one. rootFilter selects eligible roots; terms filters select their contributing records. Use any for to-many predicates: one any binds to the same child; separate any predicates may match different children; not(any) means absence. Terms axes sharing a scope correlate; different scopes combine independently. Null keys are omitted. Associations calculated per query are filter-only: filter their fields as the guidance of the owning entity requires and count each value with its own filters segment. Explicit segments retain zeros; mixed-axis domains are discovered independently of segments. Use list_entities for individual records. Permission errors mean unavailable data, not zero.',
    annotations: new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false),
)]
class AggregateEntitiesTool extends AbstractEntityTool implements DynamicInputSchemaMcpTool
{
    private const INPUT_SCHEMA_FILE = __DIR__ . '/aggregate-entities-input.schema.json';
    private const ROOT_SCOPE = '';
    private const ORDER_BY_OPTIONS = [
        'key_asc',
        'count_desc',
        'sum_desc',
    ];
    public const MAX_AXES = 2;
    public const MAX_SUM_FIELDS = 5;
    private const MAX_BUCKET_LIMIT = 1000;
    private const MAX_PREDICATES = 100;
    private const MAX_PREDICATE_DEPTH = 8;
    public const MAX_EXPLICIT_SEGMENT_COMBINATIONS = 36;
    public const DATE_HISTOGRAM_INTERVALS = [
        'year',
        'month',
        'day',
        'hour',
    ];
    public const MATCH_PREDICATE_TYPES = [
        'equals',
        'not-equals',
        'equalsAny',
        'contains',
        'prefix',
        'suffix',
    ];
    private const TEXT_PREDICATE_TYPES = [
        'contains',
        'prefix',
        'suffix',
    ];
    private const NULLABLE_PREDICATE_TYPES = [
        'equals',
        'not-equals',
    ];
    public const LOGICAL_PREDICATE_TYPES = [
        'not',
        'and',
        'or',
    ];
    public const COMPARE_OPERATORS = [
        'gt',
        'gte',
        'lt',
        'lte',
    ];

    /**
     * @param iterable<VirtualAssociationFilterResolver> $virtualAssociationFilterResolvers
     */
    public function __construct(
        EntityToolDefaultFieldsFactory $defaultFieldsFactory,
        ShopwareContextResolver $contextResolver,
        DefinitionInstanceRegistry $definitionRegistry,
        AclCriteriaValidator $aclCriteriaValidator,
        CriteriaJsonSerializer $criteriaJsonSerializer,
        EntityIdentifierNormalizer $identifierNormalizer,
        FilterValueVocabulary $filterValueVocabulary,
        private readonly EntityAggregationExecutor $executor,
        #[AutowireIterator(VirtualAssociationFilterResolver::class)]
        private readonly iterable $virtualAssociationFilterResolvers = [],
    ) {
        parent::__construct($defaultFieldsFactory, $contextResolver, $definitionRegistry, $aclCriteriaValidator, $criteriaJsonSerializer, $identifierNormalizer, $filterValueVocabulary);
    }

    /**
     * @param list<array<string, mixed>> $rootFilter
     * @param list<array<string, mixed>> $groupBy
     * @param list<string> $sum
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The root entity type to count. Use describe_entity to discover fields and associations.')]
        string $entityName,
        #[Schema(description: 'Required eligibility predicates, AND combined; [] selects all roots. For example any(lineItems, productId = A) selects orders containing A without restricting their other product contributions.')]
        array $rootFilter,
        #[Schema(description: 'Zero to two axes. [] returns one total bucket with keys []. Terms require scope (root or an association path), a scalar field relative to that scope and filter ([] for all contributions). Date histograms require a date/time field of the root or of a to-one path such as order.orderDateTime, year/month/day/hour and an IANA timezone; repeated local hours are combined under one local-hour label. Filters contain unique labelled root-relative segments, which may overlap. At most 36 explicit segment combinations.')]
        array $groupBy,
        #[Schema(description: 'key_asc (default) sorts string keys lexicographically; count_desc ranks by distinct root count and sum_desc by the first sum field, ties by string keys ascending.', enum: self::ORDER_BY_OPTIONS)]
        string $orderBy = 'key_asc',
        #[Schema(description: 'Maximum returned cells, applied only after distinct counting, summing and sorting. totalBuckets is exact even when truncated.', minimum: 1, maximum: self::MAX_BUCKET_LIMIT)]
        int $limit = self::MAX_BUCKET_LIMIT,
        #[Schema(description: 'Up to five numeric root fields, or fields on to-one paths of the root, to sum per cell, such as ["quantity"] for order_line_item or ["amountNet"] for order. Each bucket then has sums {field: total}; empty cells sum to 0. Omit for counts only.', maxItems: self::MAX_SUM_FIELDS)]
        array $sum = [],
    ): array {
        try {
            if (count($groupBy) > self::MAX_AXES || !in_array($orderBy, self::ORDER_BY_OPTIONS, true) || $limit < 1 || $limit > self::MAX_BUCKET_LIMIT) {
                throw new ToolCallException('Use zero to two axes, orderBy key_asc, count_desc or sum_desc, and limit 1–1000.');
            }
            $definition = $this->getDefinition($entityName);
            $this->assertSupportsDirectFetch($definition);
            $context = $this->getEntityReadContext();
            $this->validateReadAccess($definition, new Criteria(), $context);

            $sumFields = $this->validateSumFields($definition, $sum, $orderBy, $context);
            $remainingPredicates = self::MAX_PREDICATES;
            $rootFilter = $this->preparePredicates($definition, $rootFilter, self::ROOT_SCOPE, 0, $remainingPredicates, $context);
            $axes = $this->prepareAxes($definition, $groupBy, $remainingPredicates, $context);

            return [
                'entityName' => $definition->getEntityName(),
                'metric' => 'distinct_root_count',
                ...$this->executor->execute($definition, $rootFilter, $axes, $sumFields, $orderBy, $limit, $context),
            ];
        } catch (ToolCallException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }
    }

    public function resolveInputSchema(array $inputSchema): array
    {
        $schemaFileContents = file_get_contents(self::INPUT_SCHEMA_FILE);
        if ($schemaFileContents === false) {
            throw new LogicException(sprintf('Could not read the input schema file \'%s\'.', self::INPUT_SCHEMA_FILE));
        }
        $schema = Json::decodeToArray($schemaFileContents);
        foreach ($schema['properties'] as $parameter => $parameterSchema) {
            $inputSchema['properties'][$parameter] = array_replace($inputSchema['properties'][$parameter], $parameterSchema);
        }
        $inputSchema['$defs'] = [
            ...($inputSchema['$defs'] ?? []),
            ...$schema['$defs'],
        ];

        return $inputSchema;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<mixed> $sum
     * @return list<string>
     */
    private function validateSumFields(EntityDefinition $definition, array $sum, string $orderBy, Context $context): array
    {
        if (!array_is_list($sum) || count($sum) > self::MAX_SUM_FIELDS || count(array_unique($sum, SORT_REGULAR)) !== count($sum)) {
            throw new ToolCallException('sum takes up to five distinct field paths.');
        }
        if ($orderBy === 'sum_desc' && $sum === []) {
            throw new ToolCallException('orderBy sum_desc requires at least one sum field.');
        }
        foreach ($sum as $path) {
            $field = $this->validateScalarField($definition, $this->relativePath(self::ROOT_SCOPE, $path), self::ROOT_SCOPE, $context);
            if (!$field instanceof IntField && !$field instanceof FloatField) {
                throw new ToolCallException(sprintf("Sum field '%s' is not numeric. Use describe_entity to find an integer or float field.", $path));
            }
        }

        return $sum;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, mixed>> $axes
     * @return list<array<string, mixed>>
     */
    private function prepareAxes(EntityDefinition $definition, array $axes, int &$remainingPredicates, Context $context): array
    {
        $explicitSegmentCombinations = 1;
        $preparedAxes = [];
        foreach ($axes as $axis) {
            $preparedAxes[] = match ($axis['type'] ?? null) {
                'terms' => $this->prepareTermsAxis($definition, $axis, $remainingPredicates, $context),
                'date_histogram' => $this->validateDateHistogramAxis($definition, $axis, $context),
                'filters' => $this->prepareFiltersAxis($definition, $axis, $explicitSegmentCombinations, $remainingPredicates, $context),
                default => throw new ToolCallException('Use a terms, date_histogram or filters axis.'),
            };
            if ($axis['type'] === 'filters') {
                $explicitSegmentCombinations *= count($axis['segments']);
            }
        }

        return $preparedAxes;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $axis
     * @return array<string, mixed>
     */
    private function prepareTermsAxis(EntityDefinition $definition, array $axis, int &$remainingPredicates, Context $context): array
    {
        $scope = $axis['scope'] ?? null;
        if (!is_string($scope) || !isset($axis['filter']) || !is_array($axis['filter'])) {
            throw new ToolCallException('A terms axis requires scope, field and filter ([] for all contributions).');
        }
        $scope = $scope === 'root' ? self::ROOT_SCOPE : $scope;
        $this->validateScope($definition, $scope, $context);
        $fieldPath = $this->relativePath($scope, $axis['field'] ?? null);
        $this->validateScalarField($definition, $fieldPath, $scope, $context);

        return [
            ...$axis,
            'scope' => $scope,
            'field' => $fieldPath,
            'filter' => $this->preparePredicates($definition, $axis['filter'], $scope, 0, $remainingPredicates, $context),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $axis
     * @return array<string, mixed>
     */
    private function validateDateHistogramAxis(EntityDefinition $definition, array $axis, Context $context): array
    {
        $field = $this->validateScalarField($definition, $axis['field'] ?? '', self::ROOT_SCOPE, $context);
        if (!$field instanceof DateTimeField || !in_array($axis['interval'] ?? null, self::DATE_HISTOGRAM_INTERVALS, true)) {
            throw new ToolCallException('A date_histogram requires a date/time field of the root or a to-one path and interval year, month, day or hour.');
        }
        if (!in_array($axis['timezone'] ?? null, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            throw new ToolCallException('Use an IANA timezone such as Europe/Berlin or UTC.');
        }

        return $axis;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $axis
     * @return array<string, mixed>
     */
    private function prepareFiltersAxis(
        EntityDefinition $definition,
        array $axis,
        int $explicitSegmentCombinationsOfPreviousAxes,
        int &$remainingPredicates,
        Context $context,
    ): array {
        $segments = $axis['segments'] ?? [];
        $labels = array_column($segments, 'label');
        if ($segments === [] || count($labels) !== count($segments)) {
            throw new ToolCallException('A filters axis requires non-empty segments with unique string labels and filter arrays.');
        }
        if ($explicitSegmentCombinationsOfPreviousAxes * count($segments) > self::MAX_EXPLICIT_SEGMENT_COMBINATIONS) {
            throw new ToolCallException('At most 36 explicit segment combinations are supported. Use coarser segments.');
        }

        $preparedSegments = [];
        foreach ($segments as $segment) {
            if (!is_string($segment['label']) || !isset($segment['filter']) || !is_array($segment['filter'])) {
                throw new ToolCallException('Every segment requires a string label and filter ([] for all roots).');
            }
            $preparedSegments[] = [
                ...$segment,
                'filter' => $this->preparePredicates($definition, $segment['filter'], self::ROOT_SCOPE, 0, $remainingPredicates, $context),
            ];
        }

        // utf8mb4_bin ignores trailing U+0020 spaces when comparing segment keys.
        $labels = array_map(static fn(string $label): string => rtrim($label, ' '), $labels);
        if (count(array_unique($labels)) !== count($labels)) {
            throw new ToolCallException('A filters axis requires unique string labels, ignoring trailing spaces.');
        }

        return [
            ...$axis,
            'segments' => $preparedSegments,
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<mixed> $predicates
     * @return list<array<string, mixed>|Filter>
     */
    private function preparePredicates(
        EntityDefinition $definition,
        array $predicates,
        string $scope,
        int $depth,
        int &$remainingPredicates,
        Context $context,
        bool $isDisjunction = false,
    ): array {
        if ($depth > self::MAX_PREDICATE_DEPTH || !array_is_list($predicates)) {
            throw new ToolCallException('Use predicate arrays with at most eight nesting levels.');
        }

        $preparedPredicates = [];
        $virtualFilters = [];
        foreach ($predicates as $predicate) {
            if (--$remainingPredicates < 0) {
                throw new ToolCallException('At most 100 predicates are supported. Narrow or simplify the query.');
            }
            $type = $predicate['type'] ?? '';
            if ($type === 'any') {
                $preparedPredicates[] = $this->prepareAnyPredicate($definition, $predicate, $scope, $depth, $remainingPredicates, $context);
            } elseif (in_array($type, self::LOGICAL_PREDICATE_TYPES, true)) {
                $preparedPredicates[] = $this->prepareNestedPredicate($definition, $predicate, $scope, $depth, $remainingPredicates, $context);
            } else {
                $path = $this->relativePath($scope, $predicate['field'] ?? null);
                $virtualAssociationPath = $this->findVirtualAssociationPath($definition, $path);
                if ($virtualAssociationPath === null) {
                    $preparedPredicates[] = $this->prepareFieldPredicate($definition, $predicate, $path, $scope, $context);
                } else {
                    $virtualFilters[] = $this->prepareVirtualFieldPredicate($definition, $predicate, $path, $virtualAssociationPath, $scope, $context);
                }
            }
        }

        if ($isDisjunction) {
            foreach ($virtualFilters as $virtualFilter) {
                $preparedPredicates[] = [
                    'type' => 'and',
                    'scope' => $scope,
                    'filter' => $this->resolveVirtualFilters($definition, [$virtualFilter]),
                ];
            }

            return $preparedPredicates;
        }

        // A virtual association can require several of its fields in one conjunction, so the filters of a
        // conjunctive list are resolved together.
        return [
            ...$preparedPredicates,
            ...$this->resolveVirtualFilters($definition, $virtualFilters),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     * @return array<string, mixed>
     */
    private function prepareAnyPredicate(EntityDefinition $definition, array $predicate, string $scope, int $depth, int &$remainingPredicates, Context $context): array
    {
        $associationScope = $this->relativePath($scope, $predicate['association'] ?? null);
        if ($this->findVirtualAssociationPath($definition, $associationScope) === $associationScope) {
            return $this->prepareVirtualAnyPredicate($definition, $predicate, $scope, $associationScope, $depth, $remainingPredicates, $context);
        }
        $this->validateScope($definition, $associationScope, $context);

        return $this->prepareNestedPredicate($definition, $predicate, $associationScope, $depth, $remainingPredicates, $context);
    }

    /**
     * A virtual association has no rows to correlate with, so any() selects the roots its resolved filters select. Only
     * predicates on its fields keep that meaning, so other forms are rejected.
     *
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     * @return array<string, mixed>
     */
    private function prepareVirtualAnyPredicate(
        EntityDefinition $definition,
        array $predicate,
        string $scope,
        string $associationScope,
        int $depth,
        int &$remainingPredicates,
        Context $context,
    ): array {
        if (!isset($predicate['filter']) || !is_array($predicate['filter'])) {
            throw new ToolCallException('any, not, and and or require a filter array.');
        }
        $ownerPath = $this->getOwnerPath($associationScope);
        $this->validateScalarField($definition, $ownerPath === self::ROOT_SCOPE ? 'id' : $ownerPath . '.id', $scope, $context);
        if ($predicate['filter'] !== []) {
            foreach ($predicate['filter'] as $childPredicate) {
                $childType = is_array($childPredicate) ? ($childPredicate['type'] ?? '') : '';
                if ($childType === 'any' || in_array($childType, self::LOGICAL_PREDICATE_TYPES, true) || !is_array($childPredicate) || ($childPredicate['field'] ?? null) === 'id') {
                    throw new ToolCallException(sprintf(
                        "any() on '%s' only supports predicates on its fields other than id. Use not(any(%s, [])) for roots without it, and combine separate any() predicates with and, or or not.",
                        $associationScope,
                        $associationScope,
                    ));
                }
            }

            return [
                'type' => 'and',
                'scope' => $scope,
                'filter' => $this->preparePredicates($definition, $predicate['filter'], $associationScope, $depth + 1, $remainingPredicates, $context),
            ];
        }

        // Without a filter, any() asks whether the root has a row at all, which the id = null filter negates.
        if (!in_array('id', $this->getVirtualFilterFieldNames($definition, $associationScope), true)) {
            throw $this->createUnsupportedVirtualFieldException($definition, $associationScope);
        }

        return [
            'type' => 'not',
            'scope' => $scope,
            'filter' => $this->resolveVirtualFilters($definition, [
                $this->prepareVirtualFieldPredicate(
                    $definition,
                    [
                        'type' => 'equals',
                        'value' => null,
                    ],
                    $associationScope . '.id',
                    $associationScope,
                    $associationScope,
                    $context,
                ),
            ]),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     * @return array{type: string, scope: string, filter: list<array<string, mixed>|Filter>}
     */
    private function prepareNestedPredicate(EntityDefinition $definition, array $predicate, string $nestedScope, int $depth, int &$remainingPredicates, Context $context): array
    {
        if (!isset($predicate['filter']) || !is_array($predicate['filter'])) {
            throw new ToolCallException('any, not, and and or require a filter array.');
        }

        return [
            'type' => $predicate['type'],
            'scope' => $nestedScope,
            'filter' => $this->preparePredicates(
                $definition,
                $predicate['filter'],
                $nestedScope,
                $depth + 1,
                $remainingPredicates,
                $context,
                isDisjunction: $predicate['type'] === 'or',
            ),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     */
    private function prepareFieldPredicate(EntityDefinition $definition, array $predicate, string $path, string $scope, Context $context): Filter
    {
        $type = $this->getFieldPredicateType($predicate);
        $field = $this->validateScalarField($definition, $path, $scope, $context);
        if (in_array($type, self::TEXT_PREDICATE_TYPES, true) && !($field instanceof StringField || $field instanceof LongTextField)) {
            throw new ToolCallException('Text predicates require a text field.');
        }

        return $this->createFilter($definition, $predicate, $path, $this->normalizePredicateValue($type, $predicate['value'], $field, $path));
    }

    /**
     * Prepares a predicate on a field of a virtual association, which must be resolved to stored fields before the
     * aggregation compiles it.
     *
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     */
    private function prepareVirtualFieldPredicate(
        EntityDefinition $definition,
        array $predicate,
        string $path,
        string $virtualAssociationPath,
        string $scope,
        Context $context,
    ): Filter {
        $type = $this->getFieldPredicateType($predicate);
        $fieldName = mb_substr($path, mb_strlen($virtualAssociationPath) + 1);
        if (!in_array($fieldName, $this->getVirtualFilterFieldNames($definition, $virtualAssociationPath), true)) {
            throw $this->createUnsupportedVirtualFieldException($definition, $virtualAssociationPath);
        }

        // The resolved filters select the entity that owns the association, which must not be ambiguous for the scope.
        $ownerPath = $this->getOwnerPath($virtualAssociationPath);
        $isInsideVirtualScope = $scope === $virtualAssociationPath;
        $this->validateScalarField(
            $definition,
            $ownerPath === self::ROOT_SCOPE ? 'id' : $ownerPath . '.id',
            $isInsideVirtualScope ? $ownerPath : $scope,
            $context,
        );

        // A virtual field without a DAL field is validated by its resolver.
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $path);
        $field = count($fields) === count(explode('.', $path)) ? end($fields) : false;
        $value = $field !== false && $this->isSupportedScalarField($field) ? $this->normalizePredicateValue($type, $predicate['value'], $field, $path) : $predicate['value'];
        $filter = $this->createFilter($definition, $predicate, $path, $value);
        $this->validateReadAccess($definition, (new Criteria())->addFilter($filter), $context);

        return $filter;
    }

    /**
     * @param array<string, mixed> $predicate
     */
    private function getFieldPredicateType(array $predicate): string
    {
        $type = $predicate['type'] ?? '';
        if ((!in_array($type, self::MATCH_PREDICATE_TYPES, true) && $type !== 'compare') || !array_key_exists('value', $predicate)) {
            throw new ToolCallException('Use equals, not-equals, equalsAny, contains, prefix, suffix, compare, any, not, and or or predicates.');
        }
        if ($type === 'compare' && !in_array($predicate['operator'] ?? null, self::COMPARE_OPERATORS, true)) {
            throw new ToolCallException('compare requires one operator: gt, gte, lt or lte.');
        }

        return $type;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $predicate
     */
    private function createFilter(EntityDefinition $definition, array $predicate, string $path, mixed $value): Filter
    {
        if ($predicate['type'] === 'compare') {
            $serializedFilter = [
                'type' => 'range',
                'field' => $path,
                'parameters' => [$predicate['operator'] => $value],
            ];
        } else {
            $serializedFilter = [
                'type' => $predicate['type'],
                'field' => $path,
                'value' => $value,
            ];
        }

        $criteria = new Criteria();
        $this->applyParsedFiltersAndSorting($definition, $criteria, [$serializedFilter], null);

        return $criteria->getFilters()[0];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Filter> $virtualFilters
     * @return list<Filter>
     */
    private function resolveVirtualFilters(EntityDefinition $definition, array $virtualFilters): array
    {
        if ($virtualFilters === []) {
            return [];
        }
        $fieldPaths = array_merge(...array_map(fn(Filter $filter): array => $filter->getFields(), $virtualFilters));
        if (count(array_unique($fieldPaths)) !== count($fieldPaths)) {
            throw new ToolCallException('Filter each field of an association calculated per query at most once per and list. Use equalsAny or or for alternatives.');
        }
        $ownerPaths = array_unique(array_map(
            fn(string $fieldPath): string => $this->getOwnerPath((string) $this->findVirtualAssociationPath($definition, $fieldPath)),
            $fieldPaths,
        ));

        $criteria = new Criteria();
        $criteria->addFilter(...$virtualFilters);
        foreach ($this->virtualAssociationFilterResolvers as $resolver) {
            $resolver->resolveFilters($criteria);
        }
        $resolvedFilters = array_values($criteria->getFilters());

        // The aggregation evaluates a field filter on each joined row, which only matches the owner's membership
        // when the replacement stays on to-one paths of the owner.
        foreach ($resolvedFilters as $resolvedFilter) {
            foreach ($resolvedFilter->getFields() as $fieldPath) {
                $ownerDepth = 0;
                foreach ($ownerPaths as $ownerPath) {
                    if ($ownerPath !== self::ROOT_SCOPE && str_starts_with($fieldPath, $ownerPath . '.')) {
                        $ownerDepth = max($ownerDepth, count(explode('.', $ownerPath)));
                    }
                }
                foreach (array_slice(EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $fieldPath), $ownerDepth) as $field) {
                    if ($field instanceof OneToManyAssociationField || $field instanceof ManyToManyAssociationField) {
                        throw new ToolCallException(sprintf(
                            "Filters on '%s' cannot be counted with aggregate_entities, because they depend on several related records. Use list_entities instead.",
                            implode(', ', $fieldPaths),
                        ));
                    }
                }
            }
        }

        return $resolvedFilters;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return ?string the path up to and including the first virtual association of its owner in the given path
     */
    private function findVirtualAssociationPath(EntityDefinition $definition, string $path): ?string
    {
        $owner = $definition;
        $segments = explode('.', $path);
        foreach ($segments as $index => $segment) {
            foreach ($this->virtualAssociationFilterResolvers as $resolver) {
                if ($resolver->getFilterFieldNames($owner, $segment) !== null) {
                    return implode('.', array_slice($segments, 0, $index + 1));
                }
            }
            $field = $owner->getField($segment);
            if (!$field instanceof AssociationField) {
                return null;
            }
            $owner = McpEntityVisibility::getTargetDefinition($field);
        }

        return null;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getVirtualFilterFieldNames(EntityDefinition $definition, string $virtualAssociationPath): array
    {
        $owner = $definition;
        $ownerPath = $this->getOwnerPath($virtualAssociationPath);
        if ($ownerPath !== self::ROOT_SCOPE) {
            $ownerFields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $ownerPath, false);
            $ownerField = end($ownerFields);
            if (!$ownerField instanceof AssociationField) {
                return [];
            }
            $owner = McpEntityVisibility::getTargetDefinition($ownerField);
        }
        $associationName = mb_substr($virtualAssociationPath, $ownerPath === self::ROOT_SCOPE ? 0 : mb_strlen($ownerPath) + 1);
        foreach ($this->virtualAssociationFilterResolvers as $resolver) {
            $fieldNames = $resolver->getFilterFieldNames($owner, $associationName);
            if ($fieldNames !== null) {
                return $fieldNames;
            }
        }

        return [];
    }

    private function getOwnerPath(string $virtualAssociationPath): string
    {
        $separatorPosition = mb_strrpos($virtualAssociationPath, '.');

        return $separatorPosition === false ? self::ROOT_SCOPE : mb_substr($virtualAssociationPath, 0, $separatorPosition);
    }

    /** @param EntityDefinition<Entity> $definition */
    private function assertPathAvoidsVirtualAssociations(EntityDefinition $definition, string $path): void
    {
        $virtualAssociationPath = $this->findVirtualAssociationPath($definition, $path);
        if ($virtualAssociationPath !== null) {
            throw $this->createUnsupportedVirtualFieldException($definition, $virtualAssociationPath);
        }
    }

    /** @param EntityDefinition<Entity> $definition */
    private function createUnsupportedVirtualFieldException(EntityDefinition $definition, string $virtualAssociationPath): ToolCallException
    {
        $fieldNames = $this->getVirtualFilterFieldNames($definition, $virtualAssociationPath);

        return new ToolCallException(sprintf(
            "'%s' is calculated per query: %s It has no rows to group by, so count each value with its own segment of a filters axis.",
            $virtualAssociationPath,
            $fieldNames === [] ? 'it cannot be filtered.' : sprintf('predicates may only filter its fields %s, directly or in one any(), as its guidance describes.', implode(', ', $fieldNames)),
        ));
    }

    private function normalizePredicateValue(string $type, mixed $value, Field $field, string $path): mixed
    {
        if ($type === 'equalsAny') {
            if (!is_array($value) || !array_is_list($value) || $value === []) {
                throw new ToolCallException('equalsAny requires a non-empty value array.');
            }

            return array_map(fn(mixed $item): mixed => $this->normalizeScalarValue($item, $field, $path), $value);
        }
        if ($value === null && in_array($type, self::NULLABLE_PREDICATE_TYPES, true)) {
            return null;
        }

        return $this->normalizeScalarValue($value, $field, $path);
    }

    private function normalizeScalarValue(mixed $value, Field $field, string $path): mixed
    {
        if ($field instanceof DateField) {
            if (!is_string($value) || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $value) || !checkdate((int) mb_substr($value, 5, 2), (int) mb_substr($value, 8, 2), (int) mb_substr($value, 0, 4))) {
                throw new ToolCallException('Calendar date predicates require YYYY-MM-DD.');
            }

            return $value;
        }
        if ($field instanceof DateTimeField) {
            return $this->normalizeDateTimeValue($value);
        }
        $isValid = match (true) {
            $field instanceof IdField, $field instanceof FkField => is_string($value) && Uuid::isValid($value),
            $field instanceof BoolField => is_bool($value),
            $field instanceof IntField, $field instanceof FloatField => (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) && is_finite((float) $value),
            default => is_string($value),
        };
        if (!$isValid) {
            throw new ToolCallException(sprintf("Use %s for '%s'.", $this->describeExpectedValue($field), $path));
        }

        return $value;
    }

    private function normalizeDateTimeValue(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}(?:\\.\\d{1,6})?(?:Z|[+-]\\d{2}:\\d{2})$/D', $value)) {
            throw new ToolCallException('Date/time predicates require an ISO timestamp with an explicit offset.');
        }
        $dateTime = new DateTimeImmutable($value);
        if (DateTimeImmutable::getLastErrors() !== false) {
            throw new ToolCallException('Invalid date/time value.');
        }

        return $dateTime->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
    }

    private function describeExpectedValue(Field $field): string
    {
        return match (true) {
            $field instanceof IdField, $field instanceof FkField => 'a UUID',
            $field instanceof BoolField => 'a boolean',
            $field instanceof IntField, $field instanceof FloatField => 'a number',
            default => 'a string',
        };
    }

    private function relativePath(string $scope, mixed $path): string
    {
        if (!is_string($path) || $path === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_]*(?:\\.[a-zA-Z][a-zA-Z0-9_]*)*$/D', $path)) {
            throw new ToolCallException('Use a field or association path relative to the current scope.');
        }

        return $scope === self::ROOT_SCOPE ? $path : $scope . '.' . $path;
    }

    /** @param EntityDefinition<Entity> $definition */
    private function validateScope(EntityDefinition $definition, string $scope, Context $context): void
    {
        if ($scope === self::ROOT_SCOPE) {
            return;
        }
        $this->assertPathAvoidsVirtualAssociations($definition, $scope);
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $scope, false);
        if (count($fields) !== count(explode('.', $scope))) {
            throw new ToolCallException(sprintf("Unknown association '%s'. Use describe_entity.", $scope));
        }
        $owner = $definition;
        foreach ($fields as $field) {
            if (!$field instanceof AssociationField || $field->is(Runtime::class) || McpEntityVisibility::isFieldHidden($owner, $field)) {
                throw new ToolCallException(sprintf("Unsupported association '%s'. Use describe_entity.", $scope));
            }
            $owner = McpEntityVisibility::getTargetDefinition($field);
        }
        $this->validateReadAccess($definition, (new Criteria())->addAssociation($scope), $context);
    }

    /** @param EntityDefinition<Entity> $definition */
    private function validateScalarField(EntityDefinition $definition, string $path, string $scope, Context $context): Field
    {
        $this->assertPathAvoidsVirtualAssociations($definition, $path);
        $errors = $this->getFieldValidationErrors($definition, [$path]);
        if ($errors !== []) {
            throw new ToolCallException(implode(' ', $errors));
        }
        $this->validateReadAccess($definition, (new Criteria())->addFields([$path]), $context);
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $path);
        $scopeDepth = $scope === self::ROOT_SCOPE ? 0 : count(explode('.', $scope));
        foreach (array_slice($fields, $scopeDepth) as $field) {
            if ($field instanceof OneToManyAssociationField || $field instanceof ManyToManyAssociationField) {
                throw new ToolCallException(sprintf("Ambiguous to-many field '%s'. Use any or a terms scope for the association.", $path));
            }
        }
        foreach ($fields as $field) {
            if ($field->is(Runtime::class)) {
                throw new ToolCallException(sprintf("Cannot aggregate runtime field '%s'.", $path));
            }
        }
        $field = end($fields);
        if ($field === false || !$this->isSupportedScalarField($field)) {
            throw new ToolCallException(sprintf("Field '%s' is not a supported scalar field.", $path));
        }

        return $field;
    }

    private function isSupportedScalarField(Field $field): bool
    {
        return $field instanceof StringField
            || $field instanceof LongTextField
            || $field instanceof IdField
            || $field instanceof FkField
            || $field instanceof IntField
            || $field instanceof FloatField
            || $field instanceof BoolField
            || $field instanceof DateTimeField
            || $field instanceof DateField;
    }
}
