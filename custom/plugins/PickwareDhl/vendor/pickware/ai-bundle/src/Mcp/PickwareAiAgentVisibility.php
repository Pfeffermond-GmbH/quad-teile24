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

use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\AiBundle\Mcp\Tool\RequiresPickwareAiAgent;
use ReflectionClass;

class PickwareAiAgentVisibility
{
    /**
     * @param class-string|null $capabilityClassName
     */
    public function isVisibleToCaller(?string $capabilityClassName, McpCaller $caller): bool
    {
        if ($this->requiresPickwareAiAgent($capabilityClassName) && !$caller->actsForAgent()) {
            return false;
        }

        return !$this->isHiddenFromCaller($capabilityClassName, $caller);
    }

    /**
     * @param class-string|null $capabilityClassName
     */
    public function requiresPickwareAiAgent(?string $capabilityClassName): bool
    {
        return $this->hasAttribute($capabilityClassName, RequiresPickwareAiAgent::class);
    }

    /**
     * @param class-string|null $capabilityClassName
     */
    public function isHiddenFromCaller(?string $capabilityClassName, McpCaller $caller): bool
    {
        return $caller->isAgentCaller() && $this->hasAttribute($capabilityClassName, HiddenFromPickwareAiAgent::class);
    }

    /**
     * @param class-string|null $capabilityClassName
     * @param class-string $attributeClassName
     */
    private function hasAttribute(?string $capabilityClassName, string $attributeClassName): bool
    {
        if ($capabilityClassName === null) {
            return false;
        }

        return (new ReflectionClass($capabilityClassName))->getAttributes($attributeClassName) !== [];
    }
}
