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

use Mcp\Capability\Discovery\DiscoveryState;
use Mcp\Schema\Prompt;
use Mcp\Schema\ResourceTemplate;
use Mcp\Schema\Tool;
use Pickware\AiBundle\Mcp\AbstractFeatureFlagAwareMcpRegistry;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class Sdk05FeatureFlagAwareMcpRegistry extends AbstractFeatureFlagAwareMcpRegistry
{
    public function registerTool(Tool $tool, callable|array|string $handler, bool $isManual = false): void
    {
        $this->registry->registerTool($tool, $handler, $isManual);
    }

    public function registerResource(object $resource, callable|array|string $handler, bool $isManual = false): void
    {
        $this->registry->registerResource($resource, $handler, $isManual);
    }

    public function registerResourceTemplate(
        ResourceTemplate $template,
        callable|array|string $handler,
        array $completionProviders = [],
        bool $isManual = false,
    ): void {
        $this->registry->registerResourceTemplate($template, $handler, $completionProviders, $isManual);
    }

    public function registerPrompt(
        Prompt $prompt,
        callable|array|string $handler,
        array $completionProviders = [],
        bool $isManual = false,
    ): void {
        $this->registry->registerPrompt($prompt, $handler, $completionProviders, $isManual);
    }

    public function clear(): void
    {
        $this->registry->clear();
    }

    public function getDiscoveryState(): DiscoveryState
    {
        return $this->registry->getDiscoveryState();
    }

    public function setDiscoveryState(DiscoveryState $state): void
    {
        $this->registry->setDiscoveryState($state);
    }
}
