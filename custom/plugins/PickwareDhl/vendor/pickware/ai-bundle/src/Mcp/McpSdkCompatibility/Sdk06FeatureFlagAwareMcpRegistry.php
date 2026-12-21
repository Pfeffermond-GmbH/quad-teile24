<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\McpSdkCompatibility;

use Mcp\Capability\Registry\PromptReference;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Capability\Registry\ResourceTemplateReference;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Exception\ToolNotFoundException;
use Mcp\Schema\Prompt;
use Mcp\Schema\ResourceTemplate;
use Mcp\Schema\Tool;
use Pickware\AiBundle\Mcp\AbstractFeatureFlagAwareMcpRegistry;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class Sdk06FeatureFlagAwareMcpRegistry extends AbstractFeatureFlagAwareMcpRegistry
{
    public function registerTool(Tool $tool, callable|array|string $handler): ToolReference
    {
        return $this->registry->registerTool($tool, $handler);
    }

    public function registerResource(object $resource, callable|array|string $handler): ResourceReference
    {
        return $this->registry->registerResource($resource, $handler);
    }

    public function registerResourceTemplate(
        ResourceTemplate $template,
        callable|array|string $handler,
        array $completionProviders = [],
    ): ResourceTemplateReference {
        return $this->registry->registerResourceTemplate($template, $handler, $completionProviders);
    }

    public function registerPrompt(
        Prompt $prompt,
        callable|array|string $handler,
        array $completionProviders = [],
    ): PromptReference {
        return $this->registry->registerPrompt($prompt, $handler, $completionProviders);
    }

    public function unregisterTool(string $name): void
    {
        $this->registry->unregisterTool($name);
    }

    public function unregisterResource(string $uri): void
    {
        $this->registry->unregisterResource($uri);
    }

    public function unregisterResourceTemplate(string $uriTemplate): void
    {
        $this->registry->unregisterResourceTemplate($uriTemplate);
    }

    public function unregisterPrompt(string $name): void
    {
        $this->registry->unregisterPrompt($name);
    }

    public function hasTool(string $name): bool
    {
        try {
            $this->getTool($name);

            return true;
        } catch (ToolNotFoundException) {
            return false;
        }
    }

    public function hasResource(string $uri): bool
    {
        return $this->registry->hasResource($uri);
    }

    public function hasResourceTemplate(string $uriTemplate): bool
    {
        return $this->registry->hasResourceTemplate($uriTemplate);
    }

    public function hasPrompt(string $name): bool
    {
        return $this->registry->hasPrompt($name);
    }
}
