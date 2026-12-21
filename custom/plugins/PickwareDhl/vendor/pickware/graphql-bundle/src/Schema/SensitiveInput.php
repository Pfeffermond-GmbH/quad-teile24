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

use GraphQL\Type\Definition\Argument;
use GraphQL\Type\Definition\InputObjectField;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLSensitive;
use ReflectionParameter;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Carries the {@see GraphQLSensitive} marker of a PHP parameter into the config of the GraphQL argument or input
 * field built from it, so consumers of the schema can tell which input values must never be stored in plain text.
 */
#[Exclude]
final class SensitiveInput
{
    private const CONFIG_KEY = 'pickwareSensitive';

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public static function markIfSensitive(ReflectionParameter $parameter, array $config): array
    {
        if ($parameter->getAttributes(GraphQLSensitive::class) !== []) {
            $config[self::CONFIG_KEY] = true;
        }

        return $config;
    }

    public static function isSensitive(InputObjectField|Argument $definition): bool
    {
        return ($definition->config[self::CONFIG_KEY] ?? false) === true;
    }
}
