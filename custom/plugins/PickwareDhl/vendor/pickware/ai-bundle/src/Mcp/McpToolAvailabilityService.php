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

use LogicException;
use Mcp\Capability\Registry\ToolReference;
use Pickware\AiBundle\Mcp\Tool\McpToolFeatureFlags;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use ReflectionClass;

class McpToolAvailabilityService
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly PickwareAiAgentVisibility $agentVisibility,
        private readonly McpAgentResolver $agentResolver,
        private readonly McpToolPrivilegeChecker $mcpToolPrivilegeChecker,
    ) {}

    public function getCaller(): McpCaller
    {
        return $this->agentResolver->getCaller();
    }

    public function isToolEnabled(ToolReference $toolReference, McpCaller $caller): bool
    {
        $handlerClassName = $this->getHandlerClassName($toolReference);

        if (!$this->agentVisibility->isVisibleToCaller($handlerClassName, $caller)) {
            return false;
        }

        if ($this->isToolDeniedToCaller($toolReference->tool->name, $caller)) {
            return false;
        }

        if (!$this->isToolReadOnly($toolReference) && !$this->isMutationToolEnabledFor($handlerClassName, $caller)) {
            return false;
        }

        return $this->isToolHandlerFeatureFlagEnabled($handlerClassName);
    }

    /**
     * @param class-string|null $handlerClassName
     */
    public function isToolHandlerEnabled(?string $handlerClassName, bool $isReadOnly): bool
    {
        if (!$isReadOnly && !$this->isMutationToolsFeatureActive()) {
            return false;
        }

        return $this->isToolHandlerFeatureFlagEnabled($handlerClassName);
    }

    public function isMutationToolsFeatureActive(): bool
    {
        return $this->featureFlagService->isActive(McpMutationToolsProductionFeatureFlag::NAME);
    }

    /**
     * An agent may change the shop only by its own flag. The tools only an agent can use, such as sending an inbox
     * message, are how it reports rather than changes the shop, so they stay with the general flag.
     *
     * @param class-string|null $handlerClassName
     */
    private function isMutationToolEnabledFor(?string $handlerClassName, McpCaller $caller): bool
    {
        if ($caller->getOAuthAccess() === McpOAuthAccess::ReadOnly) {
            return false;
        }

        if ($caller->isAgentCaller() && !$this->doesToolHandlerRequirePickwareAiAgent($handlerClassName)) {
            return $this->featureFlagService->areAllActive([
                AgentWriteToolsDevFeatureFlag::NAME,
                AgentWriteToolsProductionFeatureFlag::NAME,
            ]);
        }

        return $this->isMutationToolsFeatureActive();
    }

    /**
     * Checks only a handler's own #[McpToolFeatureFlags] requirements, independent of the general
     * mutation-tools-availability gate.
     *
     * @param class-string|null $handlerClassName
     */
    public function isToolHandlerFeatureFlagEnabled(?string $handlerClassName): bool
    {
        if ($handlerClassName === null) {
            return true;
        }

        $featureFlagAttributes = (new ReflectionClass($handlerClassName))->getAttributes(McpToolFeatureFlags::class);
        if ($featureFlagAttributes === []) {
            return true;
        }

        /** @var McpToolFeatureFlags $requiredFeatureFlags */
        $requiredFeatureFlags = $featureFlagAttributes[0]->newInstance();

        foreach ($requiredFeatureFlags->allOf as $featureFlagName) {
            if (!$this->featureFlagService->isActive($featureFlagName)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param class-string|null $handlerClassName
     */
    public function doesToolHandlerRequirePickwareAiAgent(?string $handlerClassName): bool
    {
        return $this->agentVisibility->requiresPickwareAiAgent($handlerClassName);
    }

    /**
     * @param class-string|null $handlerClassName
     */
    public function isToolHandlerHiddenFromCaller(?string $handlerClassName, McpCaller $caller): bool
    {
        return $this->agentVisibility->isHiddenFromCaller($handlerClassName, $caller);
    }

    /**
     * An agent works from the tools it is offered, so it is not offered one its role denies.
     */
    public function isToolDeniedToCaller(string $toolName, McpCaller $caller): bool
    {
        if (!$caller->isAgentCaller()) {
            return false;
        }

        try {
            return $this->mcpToolPrivilegeChecker->isDenied($toolName);
        } catch (LogicException) {
            // Without a request context there is no role to offer tools by; a call is checked again when it is made.
            return false;
        }
    }

    private function isToolReadOnly(ToolReference $toolReference): bool
    {
        return $toolReference->tool->annotations?->readOnlyHint === true;
    }

    /**
     * @return class-string|null
     */
    public function getHandlerClassName(ToolReference $toolReference): ?string
    {
        if (!is_array($toolReference->handler) || ($toolReference->handler[1] ?? null) !== '__invoke') {
            return null;
        }

        if (is_object($toolReference->handler[0])) {
            return $toolReference->handler[0]::class;
        }

        if (!is_string($toolReference->handler[0]) || !class_exists($toolReference->handler[0])) {
            return null;
        }

        return $toolReference->handler[0];
    }
}
