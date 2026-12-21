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
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Throwable;

#[McpTool(
    name: 'add_tags',
    title: 'Add tags',
    description: 'Adds tags by name to a taggable entity. Missing tags are created automatically.',
    annotations: new ToolAnnotations(
        title: 'Add tags',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class AddTagsTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly EntityTagService $entityTagService,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @param list<array<string, string>|string> $ids
     * @param list<string> $tags
     * @return array<string, mixed>
     */
    #[Schema(properties: [
        'ids' => [
            'type' => 'array',
            'items' => [
                'type' => [
                    'object',
                    'string',
                ],
                'additionalProperties' => ['type' => 'string'],
            ],
        ],
        'tags' => [
            'type' => 'array',
            'items' => ['type' => 'string'],
        ],
    ])]
    public function __invoke(
        #[Schema(description: 'The taggable DAL entity name.')]
        string $entityName,
        #[Schema(description: 'Identifiers of the entities of the same type to update. Pass strings for single-field primary keys, or objects that map exactly the primary-key field names to values for combined primary keys.')]
        array $ids,
        #[Schema(description: 'Tag names to add. Names are trimmed; blank names are rejected.')]
        array $tags,
    ): array {
        try {
            $this->entityTagService->addTags(
                $entityName,
                $ids,
                $tags,
                $this->contextResolver->getContext(),
            );

            return ['success' => true];
        } catch (Throwable $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Missing tags are created, so which mapping tables the tool may write depends on what is
     * taggable in this installation.
     *
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'tag:read',
            'tag:create',
            'tag:update',
            ...array_map(
                static fn(string $entityName): string => sprintf('%s:create', $entityName),
                $this->entityTagService->getTagMappingEntityNames(),
            ),
        ];
    }
}
