<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use GraphQL\Error\Error;
use GraphQL\Language\AST\BooleanValueNode;
use GraphQL\Language\AST\FloatValueNode;
use GraphQL\Language\AST\IntValueNode;
use GraphQL\Language\AST\ListValueNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\NullValueNode;
use GraphQL\Language\AST\ObjectValueNode;
use GraphQL\Language\AST\StringValueNode;
use GraphQL\Type\Definition\ScalarType;

/**
 * GraphQL `JSON` scalar used for opaque DAL `JsonField` payloads.
 * Values are passed through verbatim on serialization. Literal AST values
 * are recursively converted into their PHP equivalents on input.
 */
final class JsonScalarType extends ScalarType
{
    public string $name = 'JSON';
    public ?string $description = 'A scalar that can represent any JSON value (object, array, string, number, boolean, or null).';

    public function serialize(mixed $value): mixed
    {
        return $value;
    }

    public function parseValue(mixed $value): mixed
    {
        return $value;
    }

    /**
     * @param array<string, mixed>|null $variables
     */
    public function parseLiteral(Node $valueNode, ?array $variables = null): mixed
    {
        return $this->convertLiteral($valueNode, $variables);
    }

    /**
     * @param array<string, mixed>|null $variables
     */
    private function convertLiteral(Node $valueNode, ?array $variables): mixed
    {
        if ($valueNode instanceof StringValueNode || $valueNode instanceof BooleanValueNode) {
            return $valueNode->value;
        }
        if ($valueNode instanceof IntValueNode) {
            return (int) $valueNode->value;
        }
        if ($valueNode instanceof FloatValueNode) {
            return (float) $valueNode->value;
        }
        if ($valueNode instanceof NullValueNode) {
            return null;
        }
        if ($valueNode instanceof ListValueNode) {
            $values = [];
            foreach ($valueNode->values as $element) {
                $values[] = $this->convertLiteral($element, $variables);
            }

            return $values;
        }
        if ($valueNode instanceof ObjectValueNode) {
            $object = [];
            foreach ($valueNode->fields as $field) {
                $object[$field->name->value] = $this->convertLiteral($field->value, $variables);
            }

            return $object;
        }

        throw new Error(sprintf('Cannot convert %s literal to JSON value.', $valueNode::class), $valueNode);
    }
}
