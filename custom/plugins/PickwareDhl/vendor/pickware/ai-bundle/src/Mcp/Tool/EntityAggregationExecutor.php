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

use Doctrine\DBAL\Connection;
use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\McpEntityVisibility;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\CriteriaQueryBuilder;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\QueryBuilder;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntitySearchedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Parser\SqlQueryParser;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class EntityAggregationExecutor
{
    private const ROOT_SCOPE = '';
    private const FLOAT_SUM_PRECISION = 6;

    public function __construct(
        private readonly Connection $connection,
        private readonly CriteriaQueryBuilder $criteriaQueryBuilder,
        private readonly EntityDefinitionQueryHelper $helper,
        private readonly SqlQueryParser $parser,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Filter|array<string, mixed>> $rootFilter
     * @param list<array<string, mixed>> $axes
     * @param list<string> $sumFields
     * @return array{buckets: list<array{keys: list<string>, count: int, sums?: array<string, int|float>}>, totalBuckets: int, truncated: bool}
     */
    public function execute(EntityDefinition $definition, array $rootFilter, array $axes, array $sumFields, string $orderBy, int $limit, Context $context): array
    {
        $sqlParameters = new QueryBuilder($this->connection);
        $rootIdentityColumns = array_map(
            static fn(int $index): string => 'pk' . $index,
            array_keys(array_values($definition->getPrimaryKeys()->getElements())),
        );
        $eligibleRootColumns = array_map(static fn(string $column): string => 'eligible.' . $column, $rootIdentityColumns);
        $keyColumns = array_map($this->getKeyColumn(...), array_keys($axes));
        $sumColumns = array_map($this->getSumColumn(...), array_keys($sumFields));
        $eligibleSumColumns = array_map(static fn(string $column): string => 'eligible.' . $column, $sumColumns);
        $contributionAxesByScope = $this->groupContributionAxesByScope($axes);
        // Root-scope axes without a contribution filter read to-one fields, so the eligible roots carry their keys and
        // need no second pass over the root table.
        $rootKeyAxes = [];
        $rootScopeAxes = $contributionAxesByScope[self::ROOT_SCOPE] ?? [];
        if ($rootScopeAxes !== [] && array_filter($rootScopeAxes, static fn(array $axis): bool => ($axis['filter'] ?? []) !== []) === []) {
            $rootKeyAxes = $rootScopeAxes;
            unset($contributionAxesByScope[self::ROOT_SCOPE]);
        }

        // eligible: the distinct roots that pass rootFilter, with their sum field values; every later CTE counts only these roots.
        $eligibleSql = $this->buildEligibleRootsSql($definition, $rootFilter, $rootIdentityColumns, $rootKeyAxes, $sumFields, $sqlParameters, $context);
        $ctes = ['eligible' => $eligibleSql];
        $cellJoins = [];
        $cellConditions = [];
        $cellKeySelections = [];
        $domainSqlByAxisIndex = [];
        foreach (array_keys($rootKeyAxes) as $axisIndex) {
            $cellKeySelections[$axisIndex] = $this->selectKeyFrom('eligible', $axisIndex);
            // Null keys are omitted from the buckets.
            $cellConditions[] = 'eligible.' . $this->getKeyColumn($axisIndex) . ' IS NOT NULL';
            $domainSqlByAxisIndex[$axisIndex] = sprintf('SELECT DISTINCT %1$s FROM eligible WHERE %1$s IS NOT NULL', $this->getKeyColumn($axisIndex));
        }
        $contributionsCteCount = 0;
        // contributionsN: one row per root and key for the terms/date axes of one scope, so axes sharing a scope correlate on the same child.
        foreach ($contributionAxesByScope as $scope => $scopeAxes) {
            $contributionsCte = 'contributions' . $contributionsCteCount++;
            $ctes[$contributionsCte] = $this->buildContributionsSql($definition, (string) $scope, $scopeAxes, $rootIdentityColumns, $sqlParameters, $context);
            $cellJoins[] = sprintf('INNER JOIN %s USING (%s)', $contributionsCte, implode(', ', $rootIdentityColumns));
            foreach (array_keys($scopeAxes) as $axisIndex) {
                $cellKeySelections[$axisIndex] = $this->selectKeyFrom($contributionsCte, $axisIndex);
                $domainSqlByAxisIndex[$axisIndex] = sprintf('SELECT DISTINCT %s FROM %s', $this->getKeyColumn($axisIndex), $contributionsCte);
            }
        }

        // domainN of a filters axis lists its labels; joining it on segment membership yields one row per root and segment the root belongs to.
        $segmentAxes = array_filter($axes, static fn(array $axis): bool => $axis['type'] === 'filters');
        foreach ($segmentAxes as $axisIndex => $axis) {
            $domainCte = $this->getDomainCte($axisIndex);
            $labelParameters = array_map(
                static fn(array $segment): string => $sqlParameters->createNamedParameter($segment['label']),
                $axis['segments'],
            );
            $ctes[$domainCte] = implode(' UNION ALL ', array_map(
                fn(string $label): string => sprintf('SELECT %s AS %s', $this->toBinaryString($label), $this->getKeyColumn($axisIndex)),
                $labelParameters,
            ));
            $segmentMemberships = array_map(
                fn(array $segment, string $label): string => sprintf(
                    '(%s.%s = %s AND (%s) IN (%s))',
                    $domainCte,
                    $this->getKeyColumn($axisIndex),
                    $label,
                    implode(', ', $eligibleRootColumns),
                    $this->buildSegmentMembersSql($definition, $segment['filter'], $sqlParameters, $context),
                ),
                $axis['segments'],
                $labelParameters,
            );
            $cellJoins[] = sprintf('INNER JOIN %s ON (%s)', $domainCte, implode(' OR ', $segmentMemberships));
            $cellKeySelections[$axisIndex] = $this->selectKeyFrom($domainCte, $axisIndex);
        }
        ksort($cellKeySelections);

        // cells: every root at most once per key combination, so the counts are distinct roots rather than joined rows
        // and each root adds its sum field values once per cell. Without joins, eligible already has one row per root.
        $ctes['cells'] = sprintf(
            'SELECT %s%s FROM eligible %s WHERE %s',
            $cellJoins === [] ? '' : 'DISTINCT ',
            implode(', ', [...$eligibleRootColumns, ...$eligibleSumColumns, ...$cellKeySelections]),
            implode(' ', $cellJoins),
            $cellConditions === [] ? 'TRUE' : implode(' AND ', $cellConditions),
        );
        $aggregates = implode(', ', [
            'COUNT(*) AS count',
            ...array_map(
                // Float sums carry binary rounding errors, which would decide sum_desc ties before PHP rounds them away.
                fn(int $index, string $column): string => sprintf(
                    $this->isFloatSumField($definition, $sumFields[$index]) ? 'ROUND(COALESCE(SUM(%1$s), 0), %2$d) AS %1$s' : 'COALESCE(SUM(%1$s), 0) AS %1$s',
                    $column,
                    self::FLOAT_SUM_PRECISION,
                ),
                array_keys($sumColumns),
                $sumColumns,
            ),
        ]);
        $ctes['counts'] = $keyColumns === [] ? 'SELECT ' . $aggregates . ' FROM cells' : sprintf(
            'SELECT %1$s, %2$s FROM cells GROUP BY %1$s',
            implode(', ', $keyColumns),
            $aggregates,
        );
        // Explicit segments must report empty cells as zero: cross join all axis domains and left join the counts onto them.
        if ($segmentAxes === []) {
            $ctes['completed'] = 'SELECT * FROM counts';
        } else {
            foreach ($domainSqlByAxisIndex as $axisIndex => $domainSql) {
                $ctes[$this->getDomainCte($axisIndex)] = $domainSql;
            }
            $ctes['completed'] = $this->buildZeroFilledCountsSql(array_keys($axes), $sumColumns);
        }

        $rows = $this->connection->fetchAllAssociative(
            $this->buildBucketsSql($ctes, $keyColumns, $orderBy, $limit),
            $sqlParameters->getParameters(),
            $sqlParameters->getParameterTypes(),
        );
        $totalBuckets = (int) ($rows[0]['total'] ?? 0);

        return [
            'buckets' => array_map(static fn(array $row): array => [
                'keys' => array_map(static fn(string $column): string => (string) $row[$column], $keyColumns),
                'count' => (int) $row['count'],
                ...($sumFields === [] ? [] : [
                    'sums' => array_combine($sumFields, array_map(
                        static function(string $column) use ($row): int|float {
                            if ((string) (int) $row[$column] === (string) $row[$column]) {
                                return (int) $row[$column];
                            }
                            $sum = round((float) $row[$column], self::FLOAT_SUM_PRECISION);

                            return $sum === floor($sum) && abs($sum) < PHP_INT_MAX ? (int) $sum : $sum;
                        },
                        $sumColumns,
                    )),
                ]),
            ], $rows),
            'totalBuckets' => $totalBuckets,
            'truncated' => $totalBuckets > count($rows),
        ];
    }

    /**
     * @param list<array<string, mixed>> $axes
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function groupContributionAxesByScope(array $axes): array
    {
        $axesByScope = [];
        foreach ($axes as $axisIndex => $axis) {
            if ($axis['type'] !== 'filters') {
                $axesByScope[$axis['scope'] ?? self::ROOT_SCOPE][$axisIndex] = $axis;
            }
        }

        return $axesByScope;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Filter|array<string, mixed>> $rootFilter
     * @param list<string> $rootIdentityColumns
     * @param array<int, array<string, mixed>> $rootKeyAxes
     * @param list<string> $sumFields
     */
    private function buildEligibleRootsSql(EntityDefinition $definition, array $rootFilter, array $rootIdentityColumns, array $rootKeyAxes, array $sumFields, QueryBuilder $sqlParameters, Context $context): string
    {
        $query = $this->createRootQuery($definition, $context);
        $this->selectDistinctRootIdentity($query, $definition, $rootIdentityColumns, $context);
        foreach ($rootKeyAxes as $axisIndex => $axis) {
            $query->addSelect($this->createAxisKey($query, $definition, $axis, $context) . ' AS ' . $this->getKeyColumn($axisIndex));
        }
        // Sum fields and root keys lie on to-one paths, so selecting them keeps one row per root.
        foreach ($sumFields as $index => $sumField) {
            $query->addSelect($this->resolveAccessor($query, $definition, $sumField, $context) . ' AS ' . $this->getSumColumn($index));
        }
        $query->andWhere($this->compilePredicates($rootFilter, self::ROOT_SCOPE, $query, $definition, $context));

        return $this->embedQuery($query, $sqlParameters);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<int, array<string, mixed>> $scopeAxes
     * @param list<string> $rootIdentityColumns
     */
    private function buildContributionsSql(EntityDefinition $definition, string $scope, array $scopeAxes, array $rootIdentityColumns, QueryBuilder $sqlParameters, Context $context): string
    {
        $query = $this->createRootQuery($definition, $context);
        $rootIdentity = $this->selectDistinctRootIdentity($query, $definition, $rootIdentityColumns, $context);
        $query->andWhere(sprintf('(%s) IN (SELECT %s FROM eligible)', implode(', ', $rootIdentity), implode(', ', $rootIdentityColumns)));
        foreach ($scopeAxes as $axisIndex => $axis) {
            if ($axis['type'] === 'terms') {
                $query->andWhere($this->compilePredicates($axis['filter'], $scope, $query, $definition, $context));
            }
            $key = $this->createAxisKey($query, $definition, $axis, $context);
            $query->addSelect($key . ' AS ' . $this->getKeyColumn($axisIndex));
            // Null keys are omitted from the buckets.
            $query->andWhere($key . ' IS NOT NULL');
        }

        return $this->embedQuery($query, $sqlParameters);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $axis
     */
    private function createAxisKey(QueryBuilder $query, EntityDefinition $definition, array $axis, Context $context): string
    {
        $key = $axis['type'] === 'terms' ? $this->createTermsKey($query, $definition, $axis['field'], $context) : $this->createDateHistogramKey($query, $definition, $axis, $context);

        // A binary collation makes grouping and key_asc ordering follow code points on both MySQL and MariaDB.
        return $this->toBinaryString($key);
    }

    /** @param EntityDefinition<Entity> $definition */
    private function isFloatSumField(EntityDefinition $definition, string $sumField): bool
    {
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $sumField);

        return end($fields) instanceof FloatField;
    }

    /** @param EntityDefinition<Entity> $definition */
    private function createTermsKey(QueryBuilder $query, EntityDefinition $definition, string $fieldPath, Context $context): string
    {
        $key = $this->resolveAccessor($query, $definition, $fieldPath, $context);
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $fieldPath);
        $field = end($fields);

        // IDs are stored as binary, so hex them into the UUID form the agent uses in filters.
        return $field instanceof IdField || $field instanceof FkField ? 'LOWER(HEX(' . $key . '))' : $key;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, mixed> $axis
     */
    private function createDateHistogramKey(QueryBuilder $query, EntityDefinition $definition, array $axis, Context $context): string
    {
        $this->assertTimezoneIsSupported($axis['timezone']);
        $dateTime = $this->resolveAccessor($query, $definition, $axis['field'], $context);
        $timezone = $query->createNamedParameter($axis['timezone']);
        $format = match ($axis['interval']) {
            'year' => '%Y',
            'month' => '%Y-%m',
            'day' => '%Y-%m-%d',
            default => '%Y-%m-%dT%H:00:00',
        };

        return "DATE_FORMAT(CONVERT_TZ({$dateTime}, '+00:00', {$timezone}), '{$format}')";
    }

    private function assertTimezoneIsSupported(string $timezone): void
    {
        if ($this->connection->fetchOne('SELECT CONVERT_TZ(\'2026-01-01 12:00:00\', \'+00:00\', ?)', [$timezone]) === null) {
            throw new ToolCallException('The database timezone tables are unavailable. Ask the shop administrator to install timezone data; no counts were returned.');
        }
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Filter|array<string, mixed>> $segmentFilter
     */
    private function buildSegmentMembersSql(EntityDefinition $definition, array $segmentFilter, QueryBuilder $sqlParameters, Context $context): string
    {
        $query = $this->createRootQuery($definition, $context);
        $query->select(...$this->getIdentityAccessors($query, $definition, self::ROOT_SCOPE, $context));
        $query->andWhere($this->compilePredicates($segmentFilter, self::ROOT_SCOPE, $query, $definition, $context));

        return $this->embedQuery($query, $sqlParameters);
    }

    /**
     * @param list<int> $axisIndexes
     * @param list<string> $sumColumns
     */
    private function buildZeroFilledCountsSql(array $axisIndexes, array $sumColumns): string
    {
        $domainKeys = array_map(fn(int $axisIndex): string => $this->getDomainCte($axisIndex) . '.' . $this->getKeyColumn($axisIndex), $axisIndexes);
        $joinConditions = array_map(fn(int $axisIndex, string $domainKey): string => 'counts.' . $this->getKeyColumn($axisIndex) . ' = ' . $domainKey, $axisIndexes, $domainKeys);
        $aggregates = [
            'COALESCE(counts.count, 0) AS count',
            ...array_map(static fn(string $column): string => sprintf('COALESCE(counts.%1$s, 0) AS %1$s', $column), $sumColumns),
        ];

        return sprintf(
            'SELECT %s, %s FROM %s LEFT JOIN counts ON %s',
            implode(', ', $domainKeys),
            implode(', ', $aggregates),
            implode(' CROSS JOIN ', array_map($this->getDomainCte(...), $axisIndexes)),
            implode(' AND ', $joinConditions),
        );
    }

    /**
     * @param array<string, string> $ctes
     * @param list<string> $keyColumns
     */
    private function buildBucketsSql(array $ctes, array $keyColumns, string $orderBy, int $limit): string
    {
        $rankings = match ($orderBy) {
            'count_desc' => ['count DESC'],
            'sum_desc' => [$this->getSumColumn(0) . ' DESC'],
            default => [],
        };
        $sorting = [
            ...$rankings,
            ...array_map(static fn(string $column): string => $column . ' ASC', $keyColumns),
        ];

        return sprintf(
            // The window count is evaluated before LIMIT, so totalBuckets stays exact when the result is truncated.
            'WITH %s SELECT *, COUNT(*) OVER () AS total FROM completed%s LIMIT %d',
            implode(', ', array_map(static fn(string $name, string $sql): string => $name . ' AS (' . $sql . ')', array_keys($ctes), $ctes)),
            $sorting === [] ? '' : ' ORDER BY ' . implode(', ', $sorting),
            $limit,
        );
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Filter|array<string, mixed>> $predicates
     */
    private function compilePredicates(array $predicates, string $scope, QueryBuilder $query, EntityDefinition $definition, Context $context): string
    {
        $conditions = array_map(fn(Filter|array $predicate): string => match (true) {
            $predicate instanceof Filter => $this->compileFieldPredicate($predicate, $query, $definition, $context),
            $predicate['type'] === 'any' => $this->compileAnyPredicate($predicate, $scope, $query, $definition, $context),
            default => $this->compileLogicalPredicate($predicate, $scope, $query, $definition, $context),
        }, $predicates);

        return $conditions === [] ? 'TRUE' : '(' . implode(' AND ', $conditions) . ')';
    }

    /** @param EntityDefinition<Entity> $definition */
    private function compileFieldPredicate(Filter $predicate, QueryBuilder $query, EntityDefinition $definition, Context $context): string
    {
        foreach ($predicate->getFields() as $fieldPath) {
            $this->resolveAccessor($query, $definition, $fieldPath, $context);
        }
        $parsed = $this->parser->parse($predicate, $definition, $context);
        foreach ($parsed->getParameters() as $key => $value) {
            $query->setParameter($key, $value, $parsed->getType($key));
        }

        return '(' . implode(' AND ', $parsed->getWheres()) . ')';
    }

    /**
     * @param array<string, mixed> $predicate
     * @param EntityDefinition<Entity> $definition
     */
    private function compileAnyPredicate(array $predicate, string $scope, QueryBuilder $query, EntityDefinition $definition, Context $context): string
    {
        // Correlate on the root and the current scope's child, so a nested any() stays on the same child.
        $outerIdentity = $this->getRootAndScopeIdentityAccessors($query, $definition, $scope, $context);
        $matchingQuery = $this->createRootQuery($definition, $context);
        $matchingQuery->select(...$this->getRootAndScopeIdentityAccessors($matchingQuery, $definition, $scope, $context));
        foreach ($this->getIdentityAccessors($matchingQuery, $definition, $predicate['scope'], $context) as $associationIdentity) {
            // The association is left-joined, so without this a root without any child would match through the null row.
            $matchingQuery->andWhere($associationIdentity . ' IS NOT NULL');
        }
        $matchingQuery->andWhere($this->compilePredicates($predicate['filter'], $predicate['scope'], $matchingQuery, $definition, $context));

        return sprintf('(%s) IN (%s)', implode(', ', $outerIdentity), $this->embedQuery($matchingQuery, $query));
    }

    /**
     * @param array<string, mixed> $predicate
     * @param EntityDefinition<Entity> $definition
     */
    private function compileLogicalPredicate(array $predicate, string $scope, QueryBuilder $query, EntityDefinition $definition, Context $context): string
    {
        $operands = array_map(
            fn(Filter|array $operand): string => $this->compilePredicates([$operand], $scope, $query, $definition, $context),
            $predicate['filter'],
        );
        $isDisjunction = $predicate['type'] === 'or';
        if ($operands === []) {
            $condition = $isDisjunction ? 'FALSE' : 'TRUE';
        } else {
            $condition = '(' . implode($isDisjunction ? ' OR ' : ' AND ', $operands) . ')';
        }

        // NOT of an unknown (NULL) condition stays NULL in SQL, so treat unknown as false before negating.
        return $predicate['type'] === 'not' ? 'NOT COALESCE((' . $condition . '), FALSE)' : $condition;
    }

    /** @param EntityDefinition<Entity> $definition */
    private function createRootQuery(EntityDefinition $definition, Context $context): QueryBuilder
    {
        /** @var Criteria<array<string, string>|string> $criteria */
        $criteria = new Criteria();
        // Lets subscribers restrict the criteria exactly as they do for a regular repository search.
        $this->eventDispatcher->dispatch(new EntitySearchedEvent($criteria, $definition, $context));
        $query = $this->criteriaQueryBuilder->build(new QueryBuilder($this->connection), $definition, $criteria, $context);
        if ($criteria->getIds() !== []) {
            $this->helper->addIdCondition($criteria, $definition, $query);
        }

        return $query;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $rootIdentityColumns
     * @return list<string>
     */
    private function selectDistinctRootIdentity(QueryBuilder $query, EntityDefinition $definition, array $rootIdentityColumns, Context $context): array
    {
        $rootIdentity = $this->getIdentityAccessors($query, $definition, self::ROOT_SCOPE, $context);
        $query->select(...array_map(
            static fn(string $accessor, string $column): string => $accessor . ' AS ' . $column,
            $rootIdentity,
            $rootIdentityColumns,
        ))->distinct();

        return $rootIdentity;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getRootAndScopeIdentityAccessors(QueryBuilder $query, EntityDefinition $definition, string $scope, Context $context): array
    {
        return [
            ...$this->getIdentityAccessors($query, $definition, self::ROOT_SCOPE, $context),
            ...($scope === self::ROOT_SCOPE ? [] : $this->getIdentityAccessors($query, $definition, $scope, $context)),
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function getIdentityAccessors(QueryBuilder $query, EntityDefinition $definition, string $scope, Context $context): array
    {
        $scopeDefinition = $definition;
        if ($scope !== self::ROOT_SCOPE) {
            $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $scope, false);
            $association = end($fields);
            assert($association instanceof AssociationField);
            $scopeDefinition = McpEntityVisibility::getTargetDefinition($association);
        }
        $identity = [];
        foreach ($scopeDefinition->getPrimaryKeys() as $primaryKey) {
            $path = $scope === self::ROOT_SCOPE ? $primaryKey->getPropertyName() : $scope . '.' . $primaryKey->getPropertyName();
            $identity[] = $this->resolveAccessor($query, $definition, $path, $context);
        }
        if ($identity === []) {
            throw new ToolCallException('This entity has no persistent primary key and cannot be aggregated.');
        }

        return $identity;
    }

    /** @param EntityDefinition<Entity> $definition */
    private function resolveAccessor(QueryBuilder $query, EntityDefinition $definition, string $fieldPath, Context $context): string
    {
        $this->helper->resolveAccessor($fieldPath, $definition, $definition->getEntityName(), $query, $context);

        return $this->helper->getFieldAccessor($fieldPath, $definition, $definition->getEntityName(), $context);
    }

    private function embedQuery(QueryBuilder $subquery, QueryBuilder $parameterTarget): string
    {
        // DBAL binds parameters only on the executed query, so move the subquery's parameters to the outer one.
        $replacements = [];
        foreach ($subquery->getParameters() as $key => $value) {
            $replacements[':' . $key] = $parameterTarget->createNamedParameter($value, $subquery->getParameterType($key));
        }

        return strtr($subquery->getSQL(), $replacements);
    }

    private function toBinaryString(string $expression): string
    {
        return 'CONVERT(' . $expression . ' USING utf8mb4) COLLATE utf8mb4_bin';
    }

    private function selectKeyFrom(string $source, int $axisIndex): string
    {
        return $source . '.' . $this->getKeyColumn($axisIndex) . ' AS ' . $this->getKeyColumn($axisIndex);
    }

    private function getKeyColumn(int $axisIndex): string
    {
        return 'k' . $axisIndex;
    }

    private function getSumColumn(int $sumIndex): string
    {
        return 's' . $sumIndex;
    }

    private function getDomainCte(int $axisIndex): string
    {
        return 'domain' . $axisIndex;
    }
}
