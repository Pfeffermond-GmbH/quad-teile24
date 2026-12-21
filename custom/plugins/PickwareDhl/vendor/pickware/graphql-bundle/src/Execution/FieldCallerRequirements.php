<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Execution;

use GraphQL\Type\Definition\FieldDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The requirements a field places on its caller, which the field factories derive from what its resolver takes and
 * record in the field's config.
 */
#[Exclude]
final class FieldCallerRequirements
{
    public const CONFIG_KEY = 'callerRequirements';

    /**
     * @return list<GraphQLCallerRequirement>
     */
    public static function of(FieldDefinition $field): array
    {
        return $field->config[self::CONFIG_KEY] ?? [];
    }

    /**
     * @param list<GraphQLCallerRequirement> $providedRequirements what the caller provides, such as a caller context's
     *     {@see GraphQLCallerContext::PROVIDED_REQUIREMENTS}
     */
    public static function areMetBy(FieldDefinition $field, array $providedRequirements): bool
    {
        return array_diff(
            array_map(fn(GraphQLCallerRequirement $requirement): string => $requirement->value, self::of($field)),
            array_map(fn(GraphQLCallerRequirement $requirement): string => $requirement->value, $providedRequirements),
        ) === [];
    }
}
