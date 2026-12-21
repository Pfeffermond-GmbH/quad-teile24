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

use Mcp\Capability\Registry\ToolReference;
use Mcp\Schema\Tool;
use Pickware\AiBundle\Mcp\Tool\DynamicInputSchemaMcpTool;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @phpstan-import-type ToolInputSchema from Tool
 */
class McpToolInputSchemaResolver
{
    public function __construct(
        #[Autowire(service: 'pickware_ai.mcp.tool_container')]
        private readonly ContainerInterface $toolContainer,
    ) {}

    public function resolveToolReference(ToolReference $toolReference): ToolReference
    {
        $dynamicInputSchemaTool = $this->getDynamicInputSchemaTool($toolReference);
        if ($dynamicInputSchemaTool === null) {
            return $toolReference;
        }

        $tool = $toolReference->tool;
        /** @var ToolInputSchema $inputSchema */
        $inputSchema = $dynamicInputSchemaTool->resolveInputSchema($tool->inputSchema);

        // By name, because newer SDKs add constructor parameters such as `execution`
        $toolArguments = [];
        foreach ((new ReflectionClass(Tool::class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $toolArguments[$parameter->getName()] = $tool->{$parameter->getName()};
        }
        $toolArguments['inputSchema'] = $inputSchema;

        return new ToolReference(
            new Tool(...$toolArguments),
            $toolReference->handler,
        );
    }

    private function getDynamicInputSchemaTool(ToolReference $toolReference): ?DynamicInputSchemaMcpTool
    {
        $handler = $toolReference->handler;
        if (!is_array($handler) || ($handler[1] ?? null) !== '__invoke') {
            return null;
        }
        if ($handler[0] instanceof DynamicInputSchemaMcpTool) {
            return $handler[0];
        }
        if (!is_string($handler[0]) || !is_subclass_of($handler[0], DynamicInputSchemaMcpTool::class)) {
            return null;
        }

        /** @var DynamicInputSchemaMcpTool */
        return $this->toolContainer->get($handler[0]);
    }
}
