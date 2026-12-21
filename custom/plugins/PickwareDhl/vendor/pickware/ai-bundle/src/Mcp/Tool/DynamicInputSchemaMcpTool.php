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

// Implemented by MCP tools whose accepted arguments depend on the installation, which their static #[Schema] cannot express.
interface DynamicInputSchemaMcpTool
{
    /**
     * @param array<string, mixed> $inputSchema the schema discovered from the tool's attributes
     * @return array<string, mixed>
     */
    public function resolveInputSchema(array $inputSchema): array;
}
