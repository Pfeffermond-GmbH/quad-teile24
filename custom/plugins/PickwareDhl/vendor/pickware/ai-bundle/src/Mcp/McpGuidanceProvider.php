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
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
/**
 * Guard guidance behind feature flags with a separate #[McpGuidanceFeatureFlags] attribute. The flags cannot
 * live on this attribute: Symfony casts an #[Autoconfigure] attribute to an array and reads every property as
 * a service-definition key, so any property added here fails container compilation.
 */
class McpGuidanceProvider extends AutoconfigureTag
{
    public const TAG_NAME = 'pickware_ai.mcp.guidance_provider';

    public function __construct()
    {
        parent::__construct(name: self::TAG_NAME);
    }
}
