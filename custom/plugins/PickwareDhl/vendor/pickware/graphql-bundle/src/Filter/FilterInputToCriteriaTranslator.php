<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Filter;

use DateTimeInterface;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\GraphqlBundle\Schema\InvalidGlobalIdException;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\AndFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\ContainsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\NotFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\OrFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\PrefixFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\SuffixFilter;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Translates a client-supplied filter input (already parsed by webonyx
 * into a nested associative array) into DAL {@see Filter} instances and
 * applies them to a {@see Criteria}.
 *
 * Implements the safety caps:
 *
 * - max recursion depth on `AND`/`OR`/`NOT`: {@see DEFAULT_MAX_DEPTH}.
 * - max number of leaf comparisons across the whole filter tree:
 *   {@see DEFAULT_MAX_LEAVES}.
 *
 * Either limit being exceeded raises a {@see FilterValidationException}
 * which surfaces on the wire as `BAD_REQUEST`.
 */
class FilterInputToCriteriaTranslator
{
    public const DEFAULT_MAX_DEPTH = 5;
    public const DEFAULT_MAX_LEAVES = 50;
    public const DEFAULT_MAX_IN_ITEMS = 100;

    public function __construct(
        private readonly int $maxDepth = self::DEFAULT_MAX_DEPTH,
        private readonly int $maxLeaves = self::DEFAULT_MAX_LEAVES,
        private readonly int $maxInItems = self::DEFAULT_MAX_IN_ITEMS,
    ) {}

    /**
     * @param array<string, mixed> $input
     */
    public function applyTo(Criteria $criteria, EntityBlueprint $entity, array $input): void
    {
        $counter = new FilterLeafCounter($this->maxLeaves);
        $filter = $this->translate($entity, $input, depth: 1, leafCounter: $counter);
        if ($filter !== null) {
            $criteria->addFilter($filter);
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function translate(EntityBlueprint $entity, array $input, int $depth, FilterLeafCounter $leafCounter): ?Filter
    {
        if ($depth > $this->maxDepth) {
            throw new FilterValidationException(sprintf('Filter input nesting exceeds the maximum depth of %d.', $this->maxDepth));
        }

        $clauses = [];

        foreach ($input as $key => $value) {
            if ($value === null) {
                continue;
            }

            if ($key === 'AND' || $key === 'OR') {
                if (!is_array($value)) {
                    continue;
                }
                $children = [];
                foreach ($value as $child) {
                    if (!is_array($child)) {
                        continue;
                    }
                    /** @var array<string, mixed> $child */
                    $translated = $this->translate($entity, $child, $depth + 1, $leafCounter);
                    if ($translated !== null) {
                        $children[] = $translated;
                    }
                }
                if ($children !== []) {
                    $clauses[] = $key === 'AND' ? new AndFilter($children) : new OrFilter($children);
                }

                continue;
            }

            if ($key === 'NOT') {
                if (!is_array($value)) {
                    continue;
                }
                /** @var array<string, mixed> $value */
                $translated = $this->translate($entity, $value, $depth + 1, $leafCounter);
                if ($translated !== null) {
                    $clauses[] = new NotFilter(NotFilter::CONNECTION_AND, [$translated]);
                }

                continue;
            }

            $field = $this->findField($entity, (string) $key);
            if ($field === null || !is_array($value)) {
                continue;
            }
            /** @var array<string, mixed> $value */
            $leaf = $this->translateScalar($entity, $field, $value, $leafCounter);
            if ($leaf !== null) {
                $clauses[] = $leaf;
            }
        }

        if ($clauses === []) {
            return null;
        }

        if (count($clauses) === 1) {
            return $clauses[0];
        }

        return new AndFilter($clauses);
    }

    private function findField(EntityBlueprint $entity, string $graphqlName): ?FieldBlueprint
    {
        foreach ($entity->scalarFields as $field) {
            if ($field->filterable && $field->graphqlName === $graphqlName) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $value
     */
    private function translateScalar(EntityBlueprint $entity, FieldBlueprint $field, array $value, FilterLeafCounter $leafCounter): ?Filter
    {
        $property = $field->dalFilterPropertyName ?? $field->dalPropertyName;
        $clauses = [];

        foreach ($value as $operator => $operand) {
            if ($operand === null && $operator !== 'isNull') {
                continue;
            }

            // The DateTime scalar parses input into DateTimeImmutable, but DAL filters
            // need a string operand they can hand to the SQL layer.
            $operand = $this->normalizeDateTimeOperand($operand);

            $filter = match ($operator) {
                'equals' => new EqualsFilter($property, $this->coerceIdValue($entity, $field, $operand)),
                'in' => is_array($operand) ? new EqualsAnyFilter($property, array_values($this->coerceIdList($entity, $field, $this->capInList($operator, $operand)))) : null,
                'notIn' => is_array($operand) ? new NotFilter(NotFilter::CONNECTION_AND, [new EqualsAnyFilter($property, array_values($this->coerceIdList($entity, $field, $this->capInList($operator, $operand))))]) : null,
                'contains' => $field->kind === ScalarKind::String ? new ContainsFilter($property, (string) $operand) : null,
                'startsWith' => $field->kind === ScalarKind::String ? new PrefixFilter($property, (string) $operand) : null,
                'endsWith' => $field->kind === ScalarKind::String ? new SuffixFilter($property, (string) $operand) : null,
                'lt' => new RangeFilter($property, [RangeFilter::LT => $operand]),
                'lte' => new RangeFilter($property, [RangeFilter::LTE => $operand]),
                'gt' => new RangeFilter($property, [RangeFilter::GT => $operand]),
                'gte' => new RangeFilter($property, [RangeFilter::GTE => $operand]),
                'before' => new RangeFilter($property, [RangeFilter::LT => $operand]),
                'after' => new RangeFilter($property, [RangeFilter::GT => $operand]),
                'isNull' => $this->translateIsNull($property, $operand),
                default => null,
            };

            if ($filter === null) {
                continue;
            }

            $leafCounter->bump();
            $clauses[] = $filter;
        }

        if ($clauses === []) {
            return null;
        }

        if (count($clauses) === 1) {
            return $clauses[0];
        }

        return new AndFilter($clauses);
    }

    /**
     * Caps `in`/`notIn` list length to keep individual leaves from
     * blowing up SQL `IN (...)` clauses, and rejects empty lists — DAL's
     * {@see EqualsAnyFilter} would degenerate to `IN (NULL)`, which
     * matches nothing for `in` but also (wrongly) nothing for `notIn`.
     * Throwing {@see FilterValidationException} converts to wire-level
     * `BAD_REQUEST`.
     *
     * @param array<int|string, mixed> $operand
     * @return array<int|string, mixed>
     */
    private function capInList(string $operator, array $operand): array
    {
        if ($operand === []) {
            throw new FilterValidationException(sprintf(
                'Filter operator "%s" requires a non-empty list of values.',
                $operator,
            ));
        }
        if (count($operand) > $this->maxInItems) {
            throw new FilterValidationException(sprintf(
                'Filter operator "%s" exceeds the maximum of %d list items.',
                $operator,
                $this->maxInItems,
            ));
        }

        return $operand;
    }

    private function normalizeDateTimeOperand(mixed $operand): mixed
    {
        if ($operand instanceof DateTimeInterface) {
            return $operand->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        }

        if (is_array($operand)) {
            return array_map(
                fn(mixed $item): mixed => $item instanceof DateTimeInterface ? $item->format(Defaults::STORAGE_DATE_TIME_FORMAT) : $item,
                $operand,
            );
        }

        return $operand;
    }

    private function translateIsNull(string $property, mixed $operand): Filter
    {
        $shouldBeNull = (bool) $operand;
        $isNullFilter = new EqualsFilter($property, null);
        if ($shouldBeNull) {
            return $isNullFilter;
        }

        return new NotFilter(NotFilter::CONNECTION_AND, [$isNullFilter]);
    }

    /**
     * Foreign-key fields are surfaced as opaque Relay {@see GlobalId}s on
     * the read path, so filter callers must pass a global ID for any field
     * with a non-null {@see FieldBlueprint::$fkTargetTypeName}. The value
     * is decoded back to a raw UUID for the DAL.
     *
     * Raw UUIDs and global IDs whose inner type name does not match the
     * field's declared target are rejected with {@see FilterValidationException}
     * (→ wire-level `BAD_REQUEST`).
     *
     * Every other `ID` field carries a bare UUID into the DAL, which hex-decodes
     * it into UUID bytes and would raise an internal error for anything that is
     * not a UUID. Those values are validated here so malformed input surfaces as
     * `BAD_REQUEST` too. The entity's own `id` additionally accepts the global ID
     * that the read path hands out for it.
     */
    private function coerceIdValue(EntityBlueprint $entity, FieldBlueprint $field, mixed $value): mixed
    {
        if ($field->kind !== ScalarKind::Id || !is_string($value)) {
            return $value;
        }

        if ($field->fkTargetTypeName === null) {
            return $this->coerceBareUuid($entity, $field, $value);
        }

        try {
            $decoded = GlobalId::decode($value);
        } catch (InvalidGlobalIdException) {
            throw new FilterValidationException(sprintf(
                'Filter on "%s" expects a global ID of type "%s" but received a value that is not a global ID.',
                $field->graphqlName,
                $field->fkTargetTypeName,
            ));
        }
        if ($decoded['typeName'] !== $field->fkTargetTypeName) {
            throw new FilterValidationException(sprintf(
                'Filter on "%s" expects an ID of type "%s" but received a "%s" global ID.',
                $field->graphqlName,
                $field->fkTargetTypeName,
                $decoded['typeName'],
            ));
        }
        if (!Uuid::isValid($decoded['id'])) {
            throw new FilterValidationException(sprintf(
                'Filter on "%s" received a global ID of type "%s" that does not contain a valid ID.',
                $field->graphqlName,
                $field->fkTargetTypeName,
            ));
        }

        return $decoded['id'];
    }

    private function coerceBareUuid(EntityBlueprint $entity, FieldBlueprint $field, string $value): string
    {
        if (Uuid::isValid($value)) {
            return $value;
        }

        // `id` is the one field the read path publishes as a global ID of the
        // queried type itself (see EntityTypeBuilder), so accept that form back.
        if ($field->graphqlName === 'id') {
            try {
                $decoded = GlobalId::decode($value);
            } catch (InvalidGlobalIdException) {
                $decoded = null;
            }
            if ($decoded !== null && $decoded['typeName'] === $entity->typeName && Uuid::isValid($decoded['id'])) {
                return $decoded['id'];
            }
        }

        throw new FilterValidationException(sprintf(
            'Filter on "%s" expects an ID but received a value that is not a valid ID.',
            $field->graphqlName,
        ));
    }

    /**
     * @param array<int|string, mixed> $values
     * @return array<int|string, mixed>
     */
    private function coerceIdList(EntityBlueprint $entity, FieldBlueprint $field, array $values): array
    {
        if ($field->kind !== ScalarKind::Id) {
            return $values;
        }

        return array_map(fn(mixed $value): mixed => $this->coerceIdValue($entity, $field, $value), $values);
    }
}
