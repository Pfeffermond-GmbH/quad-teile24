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

use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Pure-data root of the compiled schema cache. Each entry corresponds to
 * one registered {@see EntityExposure}.
 *
 * Stored on disk by {@see SchemaCache} as a `var_export()`-ed PHP file
 * so cold start in ephemeral cloud workers can rebuild the runtime
 * webonyx Schema without re-running DAL field introspection.
 */
#[Exclude]
final class SchemaBlueprint
{
    public function __construct(
        /** @var list<EntityBlueprint> */
        public readonly array $entities,
    ) {}

    /**
     * @param array{entities: list<EntityBlueprint>} $state
     */
    public static function __set_state(array $state): self
    {
        return new self(entities: $state['entities']);
    }
}
