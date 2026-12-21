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

#[McpToolNotDeferred]
#[McpTool(
    name: 'search_entities',
    title: 'Search entities',
    description: 'Searches for entities using a text search term. Never pass an ID as a search term—use get_entity instead. Every call must choose an explicit resultMode: "page" for discovery, disambiguation, top-N, or examples (never a complete result set), "complete" when every matching entity is required, or "count" when only the number of matches is needed. For broad fuzzy searches, inspect candidates with resultMode "page" first, then re-query with exact identifiers or filters and resultMode "complete". If no results are found, try searching from the inverse direction, for example by finding the customer before related orders. This tool operates in the live entity context: never add a versionId filter or attempt to search draft or non-live versions. A failed or permission-denied call is unavailable data, not an empty result or numeric zero.',
    annotations: new ToolAnnotations(
        title: 'Search entities',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class SearchEntitiesTool extends AbstractEntityTool
{
    /**
     * @param list<string>|null $fields
     * @param list<array<string, mixed>>|null $filter
     * @param list<array{field: string, order: string}>|null $sort
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The type of entity to search.')]
        string $entityName,
        #[Schema(description: 'The search term to use. Do not pass IDs as a search term.')]
        string $term,
        #[Schema(description: self::RESULT_MODE_SCHEMA_DESCRIPTION, enum: self::RESULT_MODE_SCHEMA_ENUM)]
        string $resultMode,
        #[Schema(
            description: 'Optional array of field names or association paths to retrieve. Use the describe_entity tool first to discover direct fields and association names, then build dot-notated association paths as needed. Each association path returns the shape of the describe_entity group its association is in: "one/embedded" and "many/embedded" associations are returned inline, "many/fetchMetadata" associations return {entityName, filter} to pass to list_entities instead of embedded entities. Not supported with resultMode "count".',
            items: self::FIELD_SCHEMA_ITEMS,
        )]
        ?array $fields = null,
        #[Schema(
            description: 'Optional array of serialized DAL filters to apply, combined with AND. Field filter types: equals, not-equals, equalsAny, range, contains, prefix, suffix. Composite filter types "not" and "multi" nest further filters recursively in "queries". Range filters keep field top-level and put comparison bounds in parameters, e.g. {"type":"range","field":"createdAt","parameters":{"gte":"2026-01-01T00:00:00.000Z","lt":"2026-02-01T00:00:00.000Z"}}.',
            items: self::FILTER_SCHEMA_ITEMS,
        )]
        ?array $filter = null,
        #[Schema(
            description: 'Optional array of sort criteria. Not supported with resultMode "count".',
            items: self::SORT_SCHEMA_ITEMS,
        )]
        ?array $sort = null,
        #[Schema(description: 'Page number. Only supported with resultMode "page".', minimum: self::DEFAULT_PAGE)]
        ?int $page = null,
        #[Schema(
            description: 'Results per page. Only supported with resultMode "page".',
            minimum: 1,
            maximum: self::MAX_LIMIT,
        )]
        ?int $limit = null,
    ): array {
        return $this->executeEntitySearch($entityName, $resultMode, $fields, $filter, $sort, $page, $limit, $term);
    }
}
