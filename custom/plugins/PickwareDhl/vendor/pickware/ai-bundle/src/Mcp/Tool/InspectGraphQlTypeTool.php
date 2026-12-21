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

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlSchemaDiscovery;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlToolsDevFeatureFlag;

#[McpTool(
    name: 'inspect_graphql_type',
    description: 'Returns standard GraphQL SDL for up to five exact type names, including argument defaults, required fields and descriptions. Each type returns at most 20 matching fields. Follow nextOffset for more fields. fieldFilter matches field-name substrings separated by spaces, commas or | and applies to every requested type; leave it empty when batching different types such as Product and PageInfo. Zero matching fields means the filter matched nothing, not that the type has no fields. referencedTypes can be inspected together in the next call.',
    annotations: new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false),
)]
#[McpToolFeatureFlags(allOf: [GraphQlToolsDevFeatureFlag::NAME])]
class InspectGraphQlTypeTool
{
    public function __construct(private readonly GraphQlSchemaDiscovery $discovery) {}

    /**
     * @param list<string> $names
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(items: ['type' => 'string', 'minLength' => 1, 'maxLength' => 200], minItems: 1, maxItems: 5)] array $names,
        #[Schema(maxLength: 100)] string $fieldFilter,
        #[Schema(minimum: 0)] int $offset,
    ): array {
        return $this->discovery->inspect($names, $fieldFilter, $offset);
    }
}
