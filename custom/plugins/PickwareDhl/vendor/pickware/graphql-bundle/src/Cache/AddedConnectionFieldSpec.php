<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use Pickware\GraphqlBundle\Exposure\AddedConnectionField;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * `var_export()`-able schema-shape half of an
 * {@see AddedConnectionField}. Carries only what the runtime schema
 * builder needs to materialise the connection field — its GraphQL name
 * and the DAL entity name of the target type. The runtime resolver half
 * stays on the declaring exposure / extension service and is looked up
 * separately, so the {@see SchemaBlueprint} cache stays serialisable.
 */
#[Exclude]
final class AddedConnectionFieldSpec
{
    public function __construct(
        public readonly string $graphqlName,
        public readonly string $targetEntityName,
    ) {}

    /**
     * @param array{graphqlName: string, targetEntityName: string} $state
     */
    public static function __set_state(array $state): self
    {
        return new self(
            graphqlName: $state['graphqlName'],
            targetEntityName: $state['targetEntityName'],
        );
    }
}
