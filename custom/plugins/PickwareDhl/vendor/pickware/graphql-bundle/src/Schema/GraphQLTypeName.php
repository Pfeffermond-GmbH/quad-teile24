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

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The name of a type in the generated schema, e.g. `Order`. Owns the GraphQL name grammar, so a string that reached
 * this type is a name the schema can carry.
 */
#[Exclude]
final readonly class GraphQLTypeName
{
    private const NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';
    private const INTROSPECTION_PREFIX = '__';

    private function __construct(
        public string $value,
    ) {}

    public static function fromString(string $name): self
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Invalid GraphQL identifier "%s". GraphQL names must match %s.',
                $name,
                self::NAME_PATTERN,
            ));
        }
        if (str_starts_with($name, self::INTROSPECTION_PREFIX)) {
            throw new InvalidArgumentException(sprintf(
                'Invalid GraphQL identifier "%s". The prefix "%s" is reserved for introspection.',
                $name,
                self::INTROSPECTION_PREFIX,
            ));
        }

        return new self($name);
    }
}
