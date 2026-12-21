<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl\Mutation;

use GraphQL\Type\Definition\Argument;
use GraphQL\Type\Definition\EnumType;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputObjectField;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ScalarType;
use GraphQL\Type\Definition\Type;
use GraphQL\Utils\AST;
use Throwable;

class GraphQlMutationToolInputSchemaFactory
{
    // Input types that contain themselves would otherwise recurse without end.
    private const MAX_DEPTH = 6;

    /**
     * @return array<string, mixed>
     */
    public function create(FieldDefinition $mutation): array
    {
        return $this->objectSchema($mutation->args, 0);
    }

    /**
     * @param array<Argument|InputObjectField> $fields
     * @return array<string, mixed>
     */
    private function objectSchema(array $fields, int $depth): array
    {
        $properties = [];
        $required = [];
        foreach ($fields as $field) {
            $property = $this->typeSchema($field->getType(), $depth);
            if (!$field->getType() instanceof NonNull) {
                // A nullable argument takes null, for example to clear a value.
                $property = $this->nullable($property);
            }
            if ($field->description) {
                $property['description'] = $field->description;
            }
            if ($field->defaultValueExists()) {
                $default = $this->externalValue($field->defaultValue, $field->getType());
                if ($default !== null || $field->defaultValue === null) {
                    $property['default'] = $default;
                }
            }
            $properties[$field->name] = $property;
            if ($field->getType() instanceof NonNull && !$field->defaultValueExists()) {
                $required[] = $field->name;
            }
        }

        return [
            'type' => 'object',
            'properties' => $properties === [] ? (object) [] : $properties,
            ...($required === [] ? [] : ['required' => $required]),
            'additionalProperties' => false,
        ];
    }

    /**
     * A default value as a caller passes it, such as an enum's value name rather than the value it stands for. Null when
     * the value cannot be written as GraphQL input, so that no default contradicts the schema.
     */
    private function externalValue(mixed $value, Type&InputType $type): mixed
    {
        try {
            $valueNode = AST::astFromValue($value, $type);
        } catch (Throwable) {
            return null;
        }

        return $valueNode === null ? null : AST::valueFromASTUntyped($valueNode);
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private function nullable(array $schema): array
    {
        if (isset($schema['type']) && is_string($schema['type'])) {
            $schema['type'] = [
                $schema['type'],
                'null',
            ];
        }
        if (isset($schema['enum']) && is_array($schema['enum'])) {
            $schema['enum'][] = null;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    private function typeSchema(Type $type, int $depth): array
    {
        if ($type instanceof NonNull) {
            return $this->typeSchema($type->getWrappedType(), $depth);
        }
        if ($type instanceof ListOfType) {
            $itemSchema = $this->typeSchema($type->getWrappedType(), $depth);

            return [
                'type' => 'array',
                'items' => $type->getWrappedType() instanceof NonNull ? $itemSchema : $this->nullable($itemSchema),
            ];
        }
        if ($type instanceof EnumType) {
            return [
                'type' => 'string',
                'enum' => array_map(fn($value): string => $value->name, $type->getValues()),
            ];
        }
        if ($type instanceof InputObjectType) {
            if ($depth >= self::MAX_DEPTH) {
                return [
                    'type' => 'object',
                    'description' => sprintf('A %s.', $type->name()),
                ];
            }
            $schema = $this->objectSchema($type->getFields(), $depth + 1);
            if ($type->description) {
                $schema['description'] = $type->description;
            }

            return $schema;
        }
        if ($type instanceof ScalarType) {
            return match ($type->name()) {
                Type::INT => ['type' => 'integer'],
                Type::FLOAT => ['type' => 'number'],
                Type::BOOLEAN => ['type' => 'boolean'],
                Type::STRING => ['type' => 'string'],
                // The JSON scalar takes any value, but the mutations that use it require an object keyed by name.
                'JSON' => [
                    'type' => 'object',
                    'description' => 'A JSON object.',
                ],
                Type::ID => [
                    'type' => 'string',
                    'description' => 'The record\'s ID, as the entity tools return it.',
                ],
                default => [
                    'type' => 'string',
                    'description' => $type->description ?? sprintf('A %s.', $type->name()),
                ],
            };
        }

        return [];
    }
}
