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

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\SchemaBlueprintCompiler;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;

/**
 * Builds the auto-generated `<TypeName>FilterInput` per exposed entity
 * The input carries:
 *
 * - one optional field per filterable scalar property, typed with the
 *   matching `<Scalar>Filter` from {@see ScalarFilterInputTypes};
 * - the recursive `AND`, `OR` (lists) and `NOT` (single) combinators
 *   that the {@see FilterInputToCriteriaTranslator} fans out into DAL
 *   `MultiFilter`/`NotFilter` instances.
 *
 * Custom-field columns and JSON columns are excluded upstream by
 * {@see SchemaBlueprintCompiler}, so this
 * factory only filters out scalar fields whose blueprint flag
 * {@see FieldBlueprint::$filterable} is
 * false.
 */
final class EntityFilterInputTypeFactory
{
    /**
     * Memoise per-entity filter input types so root and nested
     * connections that filter the same target entity share one
     * instance. Without the cache webonyx rejects the schema with
     * "Schema must contain unique named types but contains multiple
     * types named '<TypeName>FilterInput'".
     *
     * @var array<string, ?InputObjectType> keyed by `entityName`
     */
    private array $byEntityName = [];

    public function __construct(
        private readonly ScalarFilterInputTypes $scalarFilterInputTypes,
    ) {}

    public function reset(): void
    {
        $this->byEntityName = [];
        $this->scalarFilterInputTypes->reset();
    }

    /**
     * Returns null when the entity has no filterable scalar fields, so
     * the surrounding root field can omit the `filter` arg entirely
     * instead of generating an empty input type that would fail SDL
     * validation.
     */
    public function build(EntityBlueprint $entity): ?InputObjectType
    {
        if (array_key_exists($entity->entityName, $this->byEntityName)) {
            return $this->byEntityName[$entity->entityName];
        }

        $name = $entity->typeName . 'FilterInput';
        $scalarFilterInputTypes = $this->scalarFilterInputTypes;

        $hasFilterableField = false;
        foreach ($entity->scalarFields as $field) {
            if (!$field->filterable) {
                continue;
            }
            if ($scalarFilterInputTypes->forField($field) === null) {
                continue;
            }
            $hasFilterableField = true;

            break;
        }

        if (!$hasFilterableField) {
            $this->byEntityName[$entity->entityName] = null;

            return null;
        }

        $type = null;
        $type = new InputObjectType([
            FeatureFlagDirective::CONFIG_KEY => $entity->featureFlag,
            'name' => $name,
            'description' => sprintf('Filter input for `%s` connections. Combines per-field scalar filters with `AND`, `OR` and `NOT`.', $entity->typeName),
            'fields' => static function() use ($entity, $scalarFilterInputTypes, &$type): array {
                $fields = [];
                foreach ($entity->scalarFields as $field) {
                    if (!$field->filterable) {
                        continue;
                    }
                    $scalarType = $scalarFilterInputTypes->forField($field);
                    if ($scalarType === null) {
                        continue;
                    }
                    $fields[$field->graphqlName] = [
                        'type' => $scalarType,
                    ];
                }

                $self = $type;
                if ($self !== null) {
                    $fields['AND'] = ['type' => Type::listOf(Type::nonNull($self))];
                    $fields['OR'] = ['type' => Type::listOf(Type::nonNull($self))];
                    $fields['NOT'] = ['type' => $self];
                }

                return $fields;
            },
        ]);

        $this->byEntityName[$entity->entityName] = $type;

        return $type;
    }
}
