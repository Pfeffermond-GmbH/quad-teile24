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

use Mcp\Capability\Registry\PromptReference;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Capability\Registry\ResourceTemplateReference;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Capability\RegistryInterface;
use Mcp\Exception\InvalidCursorException;
use Mcp\Exception\ToolNotFoundException;
use Mcp\Schema\Page;
use Mcp\Schema\Tool;
use Pickware\AiBundle\Mcp\GraphQl\Mutation\GraphQlMutationToolProvider;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
abstract class AbstractFeatureFlagAwareMcpRegistry
{
    public function __construct(
        protected readonly RegistryInterface $registry,
        private readonly McpToolAvailabilityService $mcpToolAvailabilityService,
        // Nullable because the MCP tool tests of released erp-bundle and shipping-bundle versions omit it.
        private readonly ?McpToolInputSchemaResolver $mcpToolInputSchemaResolver = null,
        private readonly ?GraphQlMutationToolProvider $graphQlMutationToolProvider = null,
        private readonly ?McpToolDeferral $mcpToolDeferral = null,
    ) {}

    public function hasTools(): bool
    {
        return $this->registry->hasTools();
    }

    public function getTools(?int $limit = null, ?string $cursor = null): Page
    {
        $filteredTools = [];
        $caller = $this->mcpToolAvailabilityService->getCaller();

        $replacedToolHandlerClassNames = [];
        foreach ($this->registry->getTools()->references as $tool) {
            $toolReference = $this->registry->getTool($tool->name);
            if ($this->graphQlMutationToolProvider?->replacesInstalledTool($tool->name)) {
                $replacedToolHandlerClassNames[$tool->name] = $this->mcpToolAvailabilityService->getHandlerClassName($toolReference);

                continue;
            }
            if ($this->mcpToolAvailabilityService->isToolEnabled($toolReference, $caller)) {
                $resolvedTool = ($this->mcpToolInputSchemaResolver?->resolveToolReference($toolReference) ?? $toolReference)->tool;
                $filteredTools[$tool->name] = $this->mcpToolDeferral?->applyToolSearchUnlocking(
                    $resolvedTool,
                    $this->mcpToolAvailabilityService->getHandlerClassName($toolReference),
                ) ?? $resolvedTool;
            }
        }
        foreach ($this->graphQlMutationToolProvider?->getToolReferences() ?? [] as $name => $toolReference) {
            if ($this->mcpToolAvailabilityService->isToolEnabled($toolReference, $caller)) {
                // A mutation tool that takes the name of an installed tool keeps the guidances that tool names.
                $filteredTools[$name] = $this->mcpToolDeferral?->applyToolSearchUnlocking(
                    $toolReference->tool,
                    $replacedToolHandlerClassNames[$name] ?? null,
                ) ?? $toolReference->tool;
            }
        }

        if ($limit === null) {
            return new Page($filteredTools, null);
        }

        return new Page(
            $this->paginateResults($filteredTools, $limit, $cursor),
            $this->calculateNextCursor(count($filteredTools), $cursor, $limit),
        );
    }

    public function getTool(string $name): ToolReference
    {
        if ($this->graphQlMutationToolProvider?->replacesInstalledTool($name)) {
            $toolReference = $this->graphQlMutationToolProvider->getToolReference($name) ?? throw new ToolNotFoundException($name);
        } else {
            try {
                $toolReference = $this->registry->getTool($name);
            } catch (ToolNotFoundException $exception) {
                $toolReference = $this->graphQlMutationToolProvider?->getToolReference($name) ?? throw $exception;
            }
        }
        if (!$this->mcpToolAvailabilityService->isToolEnabled($toolReference, $this->mcpToolAvailabilityService->getCaller())) {
            throw new ToolNotFoundException($name);
        }

        return $this->mcpToolInputSchemaResolver?->resolveToolReference($toolReference) ?? $toolReference;
    }

    public function hasResources(): bool
    {
        return $this->registry->hasResources();
    }

    public function getResources(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getResources($limit, $cursor);
    }

    public function getResource(string $uri, bool $includeTemplates = true): ResourceReference|ResourceTemplateReference
    {
        return $this->registry->getResource($uri, $includeTemplates);
    }

    public function hasResourceTemplates(): bool
    {
        return $this->registry->hasResourceTemplates();
    }

    public function getResourceTemplates(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getResourceTemplates($limit, $cursor);
    }

    public function getResourceTemplate(string $uriTemplate): ResourceTemplateReference
    {
        return $this->registry->getResourceTemplate($uriTemplate);
    }

    public function hasPrompts(): bool
    {
        return $this->registry->hasPrompts();
    }

    public function getPrompts(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getPrompts($limit, $cursor);
    }

    public function getPrompt(string $name): PromptReference
    {
        return $this->registry->getPrompt($name);
    }

    /**
     * @param array<int|string, Tool> $items
     *
     * @return list<Tool>
     */
    private function paginateResults(array $items, int $limit, ?string $cursor = null): array
    {
        $offset = 0;
        if ($cursor !== null) {
            $decodedCursor = base64_decode($cursor, true);
            if ($decodedCursor === false || !is_numeric($decodedCursor)) {
                throw new InvalidCursorException($cursor);
            }

            $offset = (int) $decodedCursor;
            if ($offset < 0 || $offset > count($items)) {
                throw new InvalidCursorException($cursor);
            }
        }

        return array_values(array_slice($items, $offset, $limit));
    }

    private function calculateNextCursor(int $totalItems, ?string $currentCursor, int $limit): ?string
    {
        $currentOffset = 0;
        if ($currentCursor !== null) {
            $decodedCursor = base64_decode($currentCursor, true);
            if ($decodedCursor !== false && is_numeric($decodedCursor)) {
                $currentOffset = (int) $decodedCursor;
            }
        }

        $nextOffset = $currentOffset + $limit;
        if ($nextOffset < $totalItems) {
            return base64_encode((string) $nextOffset);
        }

        return null;
    }
}
