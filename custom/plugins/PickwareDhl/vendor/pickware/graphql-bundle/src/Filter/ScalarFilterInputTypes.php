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

use BackedEnum;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Schema\DateTimeScalarType;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use ReflectionClass;

/**
 * Per-scalar filter input types. One singleton instance per scalar kind
 * (and per enum class) is created per schema build so the input types can
 * be shared across all `<Type>FilterInput` types and remain referentially
 * equal during webonyx's name registration.
 */
final class ScalarFilterInputTypes
{
    /** @var array<string, InputObjectType> */
    private array $cache = [];

    public function __construct(
        private readonly DateTimeScalarType $dateTimeType,
        private readonly EnumTypeRegistry $enumTypeRegistry,
    ) {}

    public function reset(): void
    {
        $this->cache = [];
    }

    public function forField(FieldBlueprint $field): ?InputObjectType
    {
        if ($field->kind === ScalarKind::Enum) {
            return $field->enumClass !== null ? $this->enumFilter($field->enumClass) : null;
        }

        return $this->for($field->kind);
    }

    public function for(ScalarKind $kind): ?InputObjectType
    {
        return match ($kind) {
            ScalarKind::Id => $this->idFilter(),
            ScalarKind::String => $this->stringFilter(),
            ScalarKind::Int => $this->numberFilter('Int', static fn(): Type => Type::int()),
            ScalarKind::Float => $this->numberFilter('Float', static fn(): Type => Type::float()),
            ScalarKind::Boolean => $this->booleanFilter(),
            ScalarKind::DateTime => $this->dateTimeFilter(),
            ScalarKind::Json, ScalarKind::Enum, ScalarKind::PriceCollection, ScalarKind::OutputObjectList => null,
        };
    }

    /**
     * @param class-string<BackedEnum> $enumClass
     */
    private function enumFilter(string $enumClass): InputObjectType
    {
        $key = $enumClass . 'Filter';
        $enumType = $this->enumTypeRegistry->for($enumClass);

        return $this->cache[$key] ??= new InputObjectType([
            'name' => (new ReflectionClass($enumClass))->getShortName() . 'Filter',
            'fields' => [
                'equals' => ['type' => $enumType],
                'in' => ['type' => Type::listOf(Type::nonNull($enumType))],
                'isNull' => ['type' => Type::boolean()],
            ],
        ]);
    }

    private function idFilter(): InputObjectType
    {
        return $this->cache['IDFilter'] ??= new InputObjectType([
            'name' => 'IDFilter',
            'fields' => [
                'equals' => ['type' => Type::id()],
                'in' => ['type' => Type::listOf(Type::nonNull(Type::id()))],
                'notIn' => ['type' => Type::listOf(Type::nonNull(Type::id()))],
            ],
        ]);
    }

    private function stringFilter(): InputObjectType
    {
        return $this->cache['StringFilter'] ??= new InputObjectType([
            'name' => 'StringFilter',
            'fields' => [
                'equals' => ['type' => Type::string()],
                'in' => ['type' => Type::listOf(Type::nonNull(Type::string()))],
                'contains' => ['type' => Type::string()],
                'startsWith' => ['type' => Type::string()],
                'endsWith' => ['type' => Type::string()],
                'isNull' => ['type' => Type::boolean()],
            ],
        ]);
    }

    /**
     * @param callable(): Type $scalar
     */
    private function numberFilter(string $kindName, callable $scalar): InputObjectType
    {
        $key = $kindName . 'Filter';

        return $this->cache[$key] ??= new InputObjectType([
            'name' => $key,
            'fields' => [
                'equals' => ['type' => $scalar()],
                'in' => ['type' => Type::listOf(Type::nonNull($scalar()))],
                'lt' => ['type' => $scalar()],
                'lte' => ['type' => $scalar()],
                'gt' => ['type' => $scalar()],
                'gte' => ['type' => $scalar()],
                'isNull' => ['type' => Type::boolean()],
            ],
        ]);
    }

    private function booleanFilter(): InputObjectType
    {
        return $this->cache['BooleanFilter'] ??= new InputObjectType([
            'name' => 'BooleanFilter',
            'fields' => [
                'equals' => ['type' => Type::boolean()],
            ],
        ]);
    }

    private function dateTimeFilter(): InputObjectType
    {
        return $this->cache['DateTimeFilter'] ??= new InputObjectType([
            'name' => 'DateTimeFilter',
            'fields' => [
                'equals' => ['type' => $this->dateTimeType],
                'before' => ['type' => $this->dateTimeType],
                'after' => ['type' => $this->dateTimeType],
                'isNull' => ['type' => Type::boolean()],
            ],
        ]);
    }
}
