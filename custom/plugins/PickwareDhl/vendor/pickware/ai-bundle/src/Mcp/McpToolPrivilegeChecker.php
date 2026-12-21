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

use Pickware\AiBundle\Acl\McpToolAclPrivilegeCollector;
use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Mcp\GraphQl\Mutation\GraphQlMutationToolProvider;
use Symfony\Contracts\Service\ResetInterface;

class McpToolPrivilegeChecker implements ResetInterface
{
    /** @var array<string, string>|null */
    private ?array $titlesOfToolsRequiringAclPrivileges = null;

    public function __construct(
        private readonly McpToolAclPrivilegeCollector $mcpToolAclPrivilegeCollector,
        private readonly ShopwareContextResolver $shopwareContextResolver,
        private readonly GraphQlMutationToolProvider $graphQlMutationToolProvider,
    ) {}

    public function isDenied(string $toolName): bool
    {
        return $this->getDeniedToolPermission($toolName) !== null;
    }

    /**
     * The tool permission the caller's role lacks to call this tool, or null when the call is allowed.
     *
     * @return array{technicalName: string, title: string}|null
     */
    public function getDeniedToolPermission(string $toolName): ?array
    {
        // A GraphQL mutation tool replaces an installed tool of its name, so the name takes the mutation tools' permission.
        if ($this->graphQlMutationToolProvider->isGraphQlMutationTool($toolName)) {
            $toolName = GraphQlMutationToolProvider::ACL_TOOL_NAME;
        }

        $this->titlesOfToolsRequiringAclPrivileges ??= array_column(
            $this->mcpToolAclPrivilegeCollector->collectToolsRequiringAclPrivileges(),
            'title',
            'name',
        );
        if (!array_key_exists($toolName, $this->titlesOfToolsRequiringAclPrivileges)) {
            return null;
        }

        $technicalName = PickwareAiFeaturePermissionsProvider::MCP_TOOL_PRIVILEGE_PREFIX . $toolName;
        if ($this->shopwareContextResolver->getAdminApiContext()->isAllowed($technicalName)) {
            return null;
        }

        return [
            'technicalName' => $technicalName,
            'title' => $this->titlesOfToolsRequiringAclPrivileges[$toolName],
        ];
    }

    /**
     * Forgets which tools require a tool permission between requests: the GraphQL mutation tools' permission exists only
     * while their feature flag is active, which a long-running worker would otherwise not notice.
     */
    public function reset(): void
    {
        $this->titlesOfToolsRequiringAclPrivileges = null;
    }
}
