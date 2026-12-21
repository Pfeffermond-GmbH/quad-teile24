<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Restricts an #[McpGuidanceProvider] to shops where every listed feature flag is active. Guidance for an
 * unavailable feature must stay out of the catalog, because advertising it makes the model explain and promise
 * behavior the shop does not have.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
final class McpGuidanceFeatureFlags
{
    /**
     * @param list<string> $allOf
     */
    public function __construct(
        public readonly array $allOf,
    ) {}
}
