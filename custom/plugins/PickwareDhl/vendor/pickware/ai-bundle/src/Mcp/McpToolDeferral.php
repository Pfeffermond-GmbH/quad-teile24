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

use Mcp\Schema\Tool;
use Pickware\AiBundle\Mcp\Tool\ActivateGuidanceTool;
use Pickware\AiBundle\Mcp\Tool\McpToolNotDeferred;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use ReflectionClass;

/**
 * While the tool search is active, marks every tool without #[McpToolNotDeferred] as deferred: a client keeps them from
 * the model until a tool search finds them.
 */
class McpToolDeferral
{
    /**
     * Wire contract with `pickware/pickware-ai` (ai-chat-agent): a tool carrying this meta key is withheld from the model until a tool search finds it.
     */
    public const DEFERRED_META_KEY = 'pickware/deferred';

    /**
     * Wire contract with `pickware/pickware-ai` (ai-chat-agent): the names of the guidances whose instructions apply to the tool.
     */
    public const GUIDANCE_META_KEY = 'pickware/guidance';

    public function __construct(
        private readonly GuidanceRegistry $guidanceRegistry,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    /**
     * @param list<string> $guidanceNames
     *
     * @return array<string, list<string>>
     */
    public function createGuidanceMeta(array $guidanceNames): array
    {
        return [
            self::GUIDANCE_META_KEY => array_values(array_intersect($guidanceNames, $this->guidanceRegistry->getNames())),
        ];
    }

    /**
     * While the tool search is active, defers every tool without #[McpToolNotDeferred], names no guidance for it, as the
     * model finds the guidance a tool needs on its own, and describes `activate_guidance` without the tools a guidance
     * lists, which pickware-ai reads as the end of its guidance gate. Otherwise returns the tool unchanged.
     *
     * @param class-string|null $handlerClassName
     */
    public function applyToolSearchUnlocking(Tool $tool, ?string $handlerClassName): Tool
    {
        if (!$this->featureFlagService->isActive(ToolSearchUnlocksToolsRolloutFeatureFlag::NAME)) {
            return $tool;
        }
        if ($handlerClassName === ActivateGuidanceTool::class) {
            return self::withChanges($tool, ['description' => ActivateGuidanceTool::TOOL_SEARCH_DESCRIPTION]);
        }
        if ($handlerClassName !== null && (new ReflectionClass($handlerClassName))->getAttributes(McpToolNotDeferred::class) !== []) {
            return $tool;
        }

        return self::withChanges($tool, [
            'meta' => [
                ...($tool->meta ?? []),
                self::GUIDANCE_META_KEY => [],
                self::DEFERRED_META_KEY => true,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private static function withChanges(Tool $tool, array $changes): Tool
    {
        // By name, because the SDK versions differ in the constructor parameters of a tool.
        $toolArguments = [];
        foreach ((new ReflectionClass(Tool::class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $toolArguments[$parameter->getName()] = $tool->{$parameter->getName()};
        }
        $changes = array_intersect_key($changes, $toolArguments);
        if ($changes === []) {
            return $tool;
        }

        return new Tool(...[
            ...$toolArguments,
            ...$changes,
        ]);
    }
}
