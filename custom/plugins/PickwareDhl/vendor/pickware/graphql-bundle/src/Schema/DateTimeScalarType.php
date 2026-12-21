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

use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use GraphQL\Error\Error;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\StringValueNode;
use GraphQL\Type\Definition\ScalarType;

/**
 * GraphQL scalar for `DateField` / `DateTimeField`. Wire format is
 * ISO 8601 / RFC 3339 (`2026-05-07T12:34:56+00:00`).
 *
 * Implementations of `parseValue` / `parseLiteral` are intentionally permissive:
 * any string `\DateTimeImmutable` can construct is accepted. The mapper
 * normalizes output to UTC for consistency.
 */
final class DateTimeScalarType extends ScalarType
{
    public string $name = 'DateTime';
    public ?string $description = 'ISO 8601 / RFC 3339 date-time string in the format YYYY-MM-DDTHH:MM:SS+ZZ:ZZ.';

    public function serialize(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::RFC3339);
        }

        if (is_string($value) && $value !== '') {
            return (new DateTimeImmutable($value))->format(DateTimeInterface::RFC3339);
        }

        throw new Error(sprintf(
            'DateTime cannot represent non-date-time value: %s',
            is_scalar($value) ? (string) $value : get_debug_type($value),
        ));
    }

    public function parseValue(mixed $value): DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            throw new Error('DateTime must be a non-empty ISO 8601 string.');
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception $e) {
            throw new Error('DateTime is not a valid ISO 8601 string: ' . $e->getMessage(), null, null, [], null, $e);
        }
    }

    /**
     * @param array<string, mixed>|null $variables
     */
    public function parseLiteral(Node $valueNode, ?array $variables = null): DateTimeImmutable
    {
        if (!$valueNode instanceof StringValueNode) {
            throw new Error('DateTime must be provided as a string literal.', $valueNode);
        }

        return $this->parseValue($valueNode->value);
    }
}
