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

use Mcp\Capability\Registry\ToolReference;
use Mcp\Schema\Tool;
use Mcp\Server\RequestContext;
use Pickware\AiBundle\Mcp\McpToolDeferral;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Offers every GraphQL mutation the catalog names a guidance list for as an MCP tool of its own: named like the mutation,
 * described by the mutation's schema description and taking the mutation's arguments as its input.
 */
class GraphQlMutationToolProvider implements ResetInterface
{
    /**
     * The name under which the GraphQL mutation tools share one ACL feature permission, as they are generated rather than
     * installed one class each.
     */
    public const ACL_TOOL_NAME = 'graphql_mutations';

    /**
     * The installed tools a GraphQL mutation tool of another name replaces while the GraphQL mutation tools are offered,
     * as the mutations do the same. An installed tool named like a mutation tool is replaced as well. An installed tool
     * whose mutation counterpart keeps fewer of its rules stays, such as set_supplier_order_product_quantity, which refuses
     * to lower a quantity to the received quantity, or set_product_reorder_point, which keeps the target maximum.
     */
    public const REPLACED_TOOL_NAMES = [
        'add_tags',
        'remove_tags',
        'set_supplier_order_payment_status',
    ];

    /**
     * The installed tools that stay although a mutation tool would take their name, as they state the job more fully
     * than the mutation's schema description does. No mutation tool of their name is offered. transfer_stock tells
     * that it also moves stock between warehouses and is a direct stock movement, which the model otherwise mistakes
     * for a stock relocation order.
     */
    public const KEPT_TOOL_NAMES = ['transfer_stock'];

    /** @var array<string, ToolReference>|null */
    private ?array $toolReferences = null;

    public function __construct(
        private readonly GraphQlMutationCatalog $catalog,
        private readonly GraphQlMutationToolInputSchemaFactory $inputSchemaFactory,
        private readonly GraphQlMutationToolHandler $handler,
        private readonly FeatureFlagService $featureFlagService,
        private readonly McpToolDeferral $mcpToolDeferral,
    ) {}

    /**
     * @return array<string, ToolReference>
     */
    public function getToolReferences(): array
    {
        if (
            // The shared handler reads the called tool's name from the request context, which mcp/sdk 0.5 lacks.
            !class_exists(RequestContext::class)
            || !$this->featureFlagService->isActive(GraphQlMutationToolsDevFeatureFlag::NAME)
        ) {
            return [];
        }

        return $this->toolReferences ??= $this->createToolReferences();
    }

    /**
     * Forgets the tools between requests: their guidance names depend on the caller, and a long-running worker serves
     * several callers with one instance.
     */
    public function reset(): void
    {
        $this->toolReferences = null;
    }

    public function getToolReference(string $name): ?ToolReference
    {
        return $this->getToolReferences()[$name] ?? null;
    }

    public function isGraphQlMutationTool(string $name): bool
    {
        return $this->getToolReference($name) !== null;
    }

    /**
     * Whether the installed tool of this name is hidden, as a GraphQL mutation tool does its job.
     */
    public function replacesInstalledTool(string $name): bool
    {
        return $this->isGraphQlMutationTool($name)
            || ($this->getToolReferences() !== [] && in_array($name, self::REPLACED_TOOL_NAMES, true));
    }

    /**
     * @return array<string, ToolReference>
     */
    private function createToolReferences(): array
    {
        $references = [];
        $guidanceNamesByToolName = $this->catalog->getGuidanceNamesByToolName();
        foreach ($this->catalog->getMutations() as $mutation) {
            $toolName = GraphQlMutationCatalog::getToolName($mutation->name);
            if (in_array($toolName, self::KEPT_TOOL_NAMES, true)) {
                continue;
            }
            $tool = Tool::fromArray([
                'name' => $toolName,
                'inputSchema' => $this->inputSchemaFactory->create($mutation),
                'description' => $mutation->description,
                'annotations' => [
                    'readOnlyHint' => false,
                    'destructiveHint' => true,
                    'idempotentHint' => false,
                    'openWorldHint' => true,
                ],
                '_meta' => $this->mcpToolDeferral->createGuidanceMeta($guidanceNamesByToolName[$toolName]),
            ]);
            $references[$toolName] = new ToolReference($tool, [$this->handler, '__invoke']);
        }

        return $references;
    }
}
