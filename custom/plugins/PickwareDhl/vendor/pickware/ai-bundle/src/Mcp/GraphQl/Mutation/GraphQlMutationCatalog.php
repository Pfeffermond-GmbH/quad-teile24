<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl\Mutation;

use GraphQL\Type\Definition\FieldDefinition;
use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlToolContext;
use Pickware\AiBundle\Mcp\GuidanceRegistry;
use Pickware\GraphqlBundle\Execution\FieldCallerRequirements;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;

/**
 * The GraphQL mutations the MCP server offers as tools, one tool each.
 */
class GraphQlMutationCatalog
{
    public function __construct(
        private readonly GraphQlToolContext $toolContext,
        private readonly GuidanceRegistry $guidanceRegistry,
    ) {}

    /**
     * @return array<string, FieldDefinition>
     */
    public function getMutations(): array
    {
        return array_filter(
            $this->toolContext->schema()->getMutationType()?->getFields() ?? [],
            // The tools run each mutation for a GraphQLCallerContext, which carries no API token and no staged upload.
            fn(FieldDefinition $field): bool => FieldCallerRequirements::areMetBy($field, GraphQLCallerContext::PROVIDED_REQUIREMENTS),
        );
    }

    /**
     * The name of a mutation's tool: the mutation's name in snake_case, like the names of the installed tools.
     */
    public static function getToolName(string $mutationName): string
    {
        return mb_strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $mutationName));
    }

    public function getMutationByToolName(string $toolName): FieldDefinition
    {
        foreach ($this->getMutations() as $mutation) {
            if (self::getToolName($mutation->name) === $toolName) {
                return $mutation;
            }
        }

        throw new ToolCallException(sprintf('Unknown mutation tool "%s".', $toolName));
    }

    /**
     * @return array<string, list<string>> the names of the guidances that list a mutation's tool, by the tool's name
     */
    public function getGuidanceNamesByToolName(): array
    {
        $guidanceNamesByRelevantTool = $this->guidanceRegistry->getNamesByRelevantTool();
        $guidanceNamesByToolName = [];
        foreach ($this->getMutations() as $mutation) {
            $toolName = self::getToolName($mutation->name);
            $guidanceNamesByToolName[$toolName] = $guidanceNamesByRelevantTool[$toolName] ?? [];
        }

        return $guidanceNamesByToolName;
    }
}
