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

use Pickware\AclBundle\Acl\AclRoleFactory;
use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\DalBundle\Translation;
use Pickware\InstallationLibrary\AclRole\AclRole;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
class PickwareAiAgentAclRoleFactory
{
    // We need a static "magic" uuid to find this acl role. Using an easily readable 16 character string as the binary
    // representation of an uuid allows us to directly see its purpose as well.
    public const PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN = '__pckwr_ai_agent';
    public const PICKWARE_AI_REVIEW_ACL_ROLE_NAME = 'Pickware AI Review (read-only)';
    private const PICKWARE_AI_REVIEW_ACL_ROLE_DESCRIPTION = 'Used by Pickware AI to review agent runs. Grants read '
        . 'access and posting to the inbox only; agents use their own roles.';
    private const AGENT_ACL_ROLE_NAME_PREFIX = 'Pickware AI Agent: ';
    private const AGENT_ACL_ROLE_DESCRIPTION = 'Grants the Pickware AI agent named in this role what it may do in the '
        . 'shop. Restrict the agent by removing permissions here.';

    /** A review posts what it proposes to the inbox, which is the only write it makes. */
    private const MUTATION_TOOL_NAMES_USED_BY_REVIEWS = ['send_inbox_message'];

    /**
     * An agent answers questions about the shop, so it reads broadly. It must not read what holds
     * or governs access to the shop: credentials, permission assignments, and the configuration
     * that could be used to widen either.
     *
     * Knowingly left readable: `sales_channel` and `product_export` carry an access key that is a
     * public storefront identifier rather than a secret, and dropping them would cost the agent the
     * context it needs for almost every question about the shop.
     */
    private const SECURITY_CRITICAL_ENTITY_NAMES = [
        'customer_recovery',
        // Its access token is the bearer for the unauthenticated file download endpoint.
        'import_export_file',
        // Holds the carrier credentials.
        'pickware_shipping_carrier_configuration',
        'refresh_token',
        'system_config',
        'webhook',
        'webhook_event_log',
    ];

    /**
     * Whole entity families rather than single names, so an entity Shopware adds later is excluded
     * without this list having to learn about it: an app's configuration carries its secret, `acl`
     * and `integration` entities govern access to the shop, and `user` entities are admin records
     * an agent has no task that needs.
     */
    private const SECURITY_CRITICAL_ENTITY_NAME_PREFIXES = [
        'acl',
        'app',
        'integration',
        'user',
    ];

    public function __construct(
        private readonly PickwareAiFeaturePermissionsProvider $featurePermissionsProvider,
        private readonly AclRoleFactory $aclRoleFactory,
        private readonly DefinitionInstanceRegistry $definitionRegistry,
        private readonly McpToolAclPrivilegeCollector $mcpToolAclPrivilegeCollector,
    ) {}

    public function createAgentAclRole(Translation $agentLabel): AclRole
    {
        return $this->createAgentAclRoleWithPrivileges($agentLabel, $this->createAgentPrivileges());
    }

    /**
     * @param list<string> $privileges
     */
    public function createAgentAclRoleWithPrivileges(Translation $agentLabel, array $privileges): AclRole
    {
        return new AclRole(
            name: $this->createAgentAclRoleName($agentLabel),
            privileges: $privileges,
            description: self::AGENT_ACL_ROLE_DESCRIPTION,
        );
    }

    /**
     * Shared by the role and the integration of an agent, and cut to the length both columns hold.
     */
    public function createAgentAclRoleName(Translation $agentLabel): string
    {
        return mb_substr(self::AGENT_ACL_ROLE_NAME_PREFIX . $agentLabel->getGerman(), 0, 255);
    }

    public function createReviewAclRole(): AclRole
    {
        return new AclRole(
            name: self::PICKWARE_AI_REVIEW_ACL_ROLE_NAME,
            privileges: $this->createReviewPrivileges(),
            description: self::PICKWARE_AI_REVIEW_ACL_ROLE_DESCRIPTION,
        );
    }

    /**
     * What the shared role granted and a review's does not: the MCP tools that change the shop, including those hidden
     * from agents, which the shared role was granted too.
     *
     * @return list<string>
     */
    public function getPrivilegesExclusiveToAgents(): array
    {
        return array_values(array_diff($this->createPrivilegesWithEveryToolPermission(), $this->createReviewPrivileges()));
    }

    /**
     * What only the MCP tools hidden from agents grant, so an agent role copied from another role leaves it out.
     *
     * @return list<string>
     */
    public function getPrivilegesOnlyHiddenToolsGrant(): array
    {
        return array_values(array_diff($this->createPrivilegesWithEveryToolPermission(), $this->createAgentPrivileges()));
    }

    /**
     * The privileges that grant an agent those of the given MCP tools it may see.
     *
     * @param list<string> $toolNames
     * @return list<string>
     */
    public function getAgentToolPrivileges(array $toolNames): array
    {
        return $this->createToolPrivileges($this->getToolFeaturePermissions(
            fn(array $tool): bool => in_array($tool['name'], $toolNames, true) && $this->isToolGrantedToAgents($tool),
            includeMutationToolsPermission: false,
        ));
    }

    /**
     * The privileges that grant a review those of the given MCP tools it may use.
     *
     * @param list<string> $toolNames
     * @return list<string>
     */
    public function getReviewToolPrivileges(array $toolNames): array
    {
        return $this->createToolPrivileges($this->getToolFeaturePermissions(
            fn(array $tool): bool => in_array($tool['name'], $toolNames, true) && $this->isToolGrantedToReviews($tool),
            includeMutationToolsPermission: false,
        ));
    }

    /**
     * @return list<string>
     */
    private function createPrivilegesWithEveryToolPermission(): array
    {
        return $this->createPrivileges([
            $this->featurePermissionsProvider->getMcpServerFeaturePermission(),
            ...$this->featurePermissionsProvider->getMcpMutationToolFeaturePermissions(),
        ]);
    }

    /**
     * An agent never sees a tool hidden from it, so its role does not grant that tool's permission either.
     *
     * @return list<string>
     */
    private function createAgentPrivileges(): array
    {
        return $this->createPrivilegesWithToolPermissions(
            $this->isToolGrantedToAgents(...),
            includeMutationToolsPermission: true,
        );
    }

    /**
     * @return list<string>
     */
    private function createReviewPrivileges(): array
    {
        return $this->createPrivilegesWithToolPermissions(
            $this->isToolGrantedToReviews(...),
            includeMutationToolsPermission: false,
        );
    }

    /**
     * @param array{name: string, title: string, privileges: list<string>, readOnly: bool, hiddenFromPickwareAiAgent: bool} $tool
     */
    private function isToolGrantedToAgents(array $tool): bool
    {
        return !$tool['hiddenFromPickwareAiAgent'];
    }

    /**
     * @param array{name: string, title: string, privileges: list<string>, readOnly: bool, hiddenFromPickwareAiAgent: bool} $tool
     */
    private function isToolGrantedToReviews(array $tool): bool
    {
        return $tool['readOnly'] || in_array($tool['name'], self::MUTATION_TOOL_NAMES_USED_BY_REVIEWS, true);
    }

    /**
     * @param callable(array{name: string, title: string, privileges: list<string>, readOnly: bool, hiddenFromPickwareAiAgent: bool}): bool $isToolGranted
     * @return list<string>
     */
    private function createPrivilegesWithToolPermissions(callable $isToolGranted, bool $includeMutationToolsPermission): array
    {
        return $this->createPrivileges([
            $this->featurePermissionsProvider->getMcpServerFeaturePermission(),
            ...$this->getToolFeaturePermissions($isToolGranted, $includeMutationToolsPermission),
        ]);
    }

    /**
     * @param callable(array{name: string, title: string, privileges: list<string>, readOnly: bool, hiddenFromPickwareAiAgent: bool}): bool $isToolGranted
     * @return list<FeaturePermission>
     */
    private function getToolFeaturePermissions(callable $isToolGranted, bool $includeMutationToolsPermission): array
    {
        $grantedPermissionNames = [];
        if ($includeMutationToolsPermission) {
            $grantedPermissionNames[] = PickwareAiFeaturePermissionsProvider::MCP_MUTATION_TOOLS_PRIVILEGE;
        }
        foreach ($this->mcpToolAclPrivilegeCollector->collectToolsRequiringAclPrivileges() as $tool) {
            if ($isToolGranted($tool)) {
                $grantedPermissionNames[] = PickwareAiFeaturePermissionsProvider::MCP_TOOL_PRIVILEGE_PREFIX . $tool['name'];
            }
        }

        return array_values(array_filter(
            $this->featurePermissionsProvider->getMcpMutationToolFeaturePermissions(),
            fn(FeaturePermission $featurePermission): bool => in_array(
                $featurePermission->getTechnicalName(),
                $grantedPermissionNames,
                true,
            ),
        ));
    }

    /**
     * @param list<FeaturePermission> $featurePermissions
     * @return list<string>
     */
    private function createToolPrivileges(array $featurePermissions): array
    {
        $privileges = array_values(array_unique(array_merge([], ...array_map(
            fn(FeaturePermission $featurePermission): array => $this->aclRoleFactory
                ->createFeaturePermissionPrivileges($featurePermission),
            $featurePermissions,
        ))));
        sort($privileges);

        return $privileges;
    }

    /**
     * @param list<FeaturePermission> $featurePermissions
     * @return list<string>
     */
    private function createPrivileges(array $featurePermissions): array
    {
        $privileges = [
            ...array_merge(...array_map(
                fn(FeaturePermission $featurePermission): array => $this->aclRoleFactory
                    ->createFeaturePermissionPrivileges($featurePermission),
                $featurePermissions,
            )),
            ...$this->getReadPrivilegesForEntityNames($this->getRegisteredEntityNames()),
        ];
        $privileges = array_values(array_unique($privileges));
        sort($privileges);

        return $privileges;
    }

    /**
     * @return list<string>
     */
    public function getRegisteredEntityNames(): array
    {
        $entityNames = array_map(
            fn(EntityDefinition $definition): string => $definition->getEntityName(),
            $this->definitionRegistry->getDefinitions(),
        );
        $entityNames = array_values(array_unique($entityNames));
        sort($entityNames);

        return $entityNames;
    }

    /**
     * @param list<string> $entityNames
     * @return list<string>
     */
    public function getReadPrivilegesForEntityNames(array $entityNames): array
    {
        $privileges = [];

        foreach ($entityNames as $entityName) {
            if ($this->isSecurityCritical($entityName)) {
                continue;
            }

            $privileges[] = sprintf('%s:read', $entityName);
        }

        sort($privileges);

        return $privileges;
    }

    private function isSecurityCritical(string $entityName): bool
    {
        if (in_array($entityName, self::SECURITY_CRITICAL_ENTITY_NAMES, true)) {
            return true;
        }

        foreach (self::SECURITY_CRITICAL_ENTITY_NAME_PREFIXES as $prefix) {
            if ($entityName === $prefix || str_starts_with($entityName, $prefix . '_')) {
                return true;
            }
        }

        return false;
    }
}
