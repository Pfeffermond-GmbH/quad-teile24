<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Named the guidances whose instructions apply to an MCP tool. The MCP server no longer reads it: a guidance lists its
 * tools in its front-matter `metadata.relevant-tools`. Released bundles still carry it on their tools.
 *
 * @deprecated next-major Has no effect. Will be removed when no supported release of another bundle uses it.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
final class McpToolGuidance
{
    /** @var list<string> */
    public readonly array $guidanceNames;

    public function __construct(string ...$guidanceNames)
    {
        $this->guidanceNames = array_values($guidanceNames);
    }
}
