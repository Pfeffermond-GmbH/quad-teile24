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
 * Named the GraphQL access scopes an #[McpGuidanceProvider] explains, so that the tool of every mutation that required one
 * of them named that guidance. The MCP server no longer reads it: the model finds the guidance a tool needs on its own.
 * Released bundles still carry it on their guidance providers.
 *
 * @deprecated next-major Has no effect. Will be removed when no supported release of another bundle uses it.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
final class McpGuidanceAccessScopes
{
    /** @var list<string> */
    public readonly array $technicalNames;

    public function __construct(string ...$technicalNames)
    {
        $this->technicalNames = array_values($technicalNames);
    }
}
