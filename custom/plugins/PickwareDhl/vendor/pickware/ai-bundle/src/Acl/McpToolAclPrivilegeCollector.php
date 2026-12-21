<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Acl;

use Mcp\Capability\Attribute\McpTool;
use Pickware\AiBundle\Mcp\GraphQl\Mutation\GraphQlMutationToolProvider;
use Pickware\AiBundle\Mcp\GraphQl\Mutation\GraphQlMutationToolsDevFeatureFlag;
use Pickware\AiBundle\Mcp\Tool\AclPrivilegeRequiringMcpTool;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ServiceProviderInterface;

class McpToolAclPrivilegeCollector
{
    /**
     * @param ServiceProviderInterface<object> $toolContainer
     */
    public function __construct(
        #[Autowire(service: 'pickware_ai.mcp.tool_container')]
        private readonly ServiceProviderInterface $toolContainer,
        // Nullable because the MCP tool tests of released bundles construct the collector without it.
        private readonly ?FeatureFlagService $featureFlagService = null,
    ) {}

    /**
     * Collects the privileges of every installed MCP tool, keeping them attributed to the tool that requires them so
     * each tool can be granted on its own. Feature flags are deliberately ignored: a flag can be switched on long
     * after a role was written, and a role that then has to be repaired by hand is worse than one that covers the
     * tools the installation ships. Tools are ordered by name, and a tool that requires no privileges is left out.
     *
     * @return list<array{name: string, title: string, privileges: list<string>, readOnly: bool, hiddenFromPickwareAiAgent: bool}>
     */
    public function collectToolsRequiringAclPrivileges(): array
    {
        $tools = [];

        foreach (array_keys($this->toolContainer->getProvidedServices()) as $handlerClassName) {
            if (!is_subclass_of($handlerClassName, AclPrivilegeRequiringMcpTool::class)) {
                continue;
            }

            /** @var AclPrivilegeRequiringMcpTool $tool */
            $tool = $this->toolContainer->get($handlerClassName);
            $privileges = $tool->getRequiredAclPrivileges();
            if ($privileges === []) {
                continue;
            }

            $reflectionClass = new ReflectionClass($handlerClassName);
            $attributes = $reflectionClass->getAttributes(McpTool::class);
            /** @var McpTool|null $mcpTool */
            $mcpTool = $attributes === [] ? null : $attributes[0]->newInstance();
            // The MCP SDK falls back to the short class name when the attribute omits the tool name.
            $name = $mcpTool->name ?? $reflectionClass->getShortName();

            $tools[] = [
                'name' => $name,
                'title' => $mcpTool->title ?? $name,
                'privileges' => $privileges,
                'readOnly' => $mcpTool?->annotations?->readOnlyHint === true,
                'hiddenFromPickwareAiAgent' => $reflectionClass->getAttributes(HiddenFromPickwareAiAgent::class) !== [],
            ];
        }

        // Unlike an installed tool's, this permission exists only while the GraphQL mutation tools are developed behind
        // their flag, so that switching it off leaves roles and the role editor as they were.
        if ($this->featureFlagService?->isActive(GraphQlMutationToolsDevFeatureFlag::NAME)) {
            $tools[] = [
                'name' => GraphQlMutationToolProvider::ACL_TOOL_NAME,
                'title' => 'GraphQL mutations',
                'privileges' => [PickwareAiFeaturePermissionsProvider::MCP_MUTATION_TOOLS_PRIVILEGE],
                'readOnly' => false,
                'hiddenFromPickwareAiAgent' => false,
            ];
        }

        usort(
            $tools,
            static fn(array $firstTool, array $secondTool): int => $firstTool['name'] <=> $secondTool['name'],
        );

        return $tools;
    }
}
