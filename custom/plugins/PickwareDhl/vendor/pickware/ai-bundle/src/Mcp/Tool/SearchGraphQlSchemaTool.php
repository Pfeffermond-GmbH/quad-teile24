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
    name: 'search_graphql_schema',
    description: 'Finds Pickware GraphQL query fields and types by name or description. Use short English terms such as "product stock", or qualified field names such as "Query.products". Returns up to 12 signatures, descriptions for the top three matches, and one schema-validated query template with up to 12 node field signatures. Use inspect_graphql_type for other descriptions or more fields at nextFieldsOffset. Adapt a template’s page size, filters and fields to answer the task in the first query; it already includes the connection structure. That query also checks access, so skip a separate template-only permission probe. Schema visibility does not imply permission; report access errors from execution. Inspect only unfamiliar field semantics, input types or enums. Pass nextOffset as offset with the same terms for more matches.',
    annotations: new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false),
)]
#[McpToolFeatureFlags(allOf: [GraphQlToolsDevFeatureFlag::NAME])]
class SearchGraphQlSchemaTool
{
    public function __construct(private readonly GraphQlSchemaDiscovery $discovery) {}

    /** @return array<string, mixed> */
    public function __invoke(
        #[Schema(minLength: 1, maxLength: 200)] string $terms,
        #[Schema(minimum: 0)] int $offset,
    ): array {
        return $this->discovery->search($terms, $offset);
    }
}
