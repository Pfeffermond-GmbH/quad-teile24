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

use Pickware\AclBundle\FeaturePermission\FeatureCategory;
use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\AclBundle\FeaturePermission\FeaturePermissionsProvider;
use Pickware\AiBundle\Agent\ChatProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageContextElementDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageStepDefinition;
use Pickware\AiBundle\Mcp\McpToolAvailabilityService;
use Pickware\DalBundle\Translation;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineHistory\StateMachineHistoryDefinition;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateDefinition;
use Shopware\Core\System\User\UserDefinition;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: FeaturePermissionsProvider::DI_CONTAINER_TAG)]
class PickwareAiFeaturePermissionsProvider extends FeaturePermissionsProvider
{
    public const CHAT_PRIVILEGE = 'pickware_ai_chat';
    public const INBOX_PRIVILEGE = 'pickware_ai_inbox';
    public const AGENTS_PRIVILEGE = 'pickware_ai_agents';

    /**
     * Checked by the Pickware AI app before it changes the knowledge base, so it is a wire contract with that app.
     */
    public const KNOWLEDGE_PRIVILEGE = 'pickware_ai_knowledge';

    public const MCP_SERVER_PRIVILEGE = 'pickware_ai_mcp_server';

    /**
     * Held by every role that may use MCP mutation tools, which is what a migration adding the feature permission of a
     * new tool anchors on: the MCP server privilege alone also covers roles that only use the read-only tools.
     */
    public const MCP_MUTATION_TOOLS_PRIVILEGE = 'pickware_ai_mcp_mutation_tools';

    public const MCP_TOOL_PRIVILEGE_PREFIX = 'pickware_ai_mcp_tool_';
    private const CATEGORY_TECHNICAL_NAME = 'pickware_ai';

    private readonly FeaturePermission $mcpServerFeaturePermission;

    /**
     * @var list<FeaturePermission>
     */
    private readonly array $mcpMutationToolFeaturePermissions;

    public function __construct(
        McpToolAclPrivilegeCollector $mcpToolAclPrivilegeCollector,
        McpToolAvailabilityService $mcpToolAvailabilityService,
        FeatureFlagService $featureFlagService,
    ) {
        $mcpServerPermission = new FeaturePermission(
            technicalName: self::MCP_SERVER_PRIVILEGE,
            translatedName: new Translation(
                german: 'MCP',
                english: 'MCP',
            ),
            privileges: [
                self::MCP_SERVER_PRIVILEGE,
            ],
        );
        // Tools ship across bundles, so the children are built from the installed ones and their English-only
        // MCP titles.
        $mcpToolPermissions = array_map(
            fn(array $mcpTool) => new FeaturePermission(
                technicalName: self::MCP_TOOL_PRIVILEGE_PREFIX . $mcpTool['name'],
                translatedName: new Translation(
                    german: $mcpTool['title'],
                    english: $mcpTool['title'],
                ),
                privileges: $mcpTool['privileges'],
            ),
            $mcpToolAclPrivilegeCollector->collectToolsRequiringAclPrivileges(),
        );
        $mcpMutationToolsPermission = new FeaturePermission(
            technicalName: self::MCP_MUTATION_TOOLS_PRIVILEGE,
            translatedName: new Translation(
                german: 'MCP-Mutation-Tools',
                english: 'MCP mutation tools',
            ),
            privileges: [
                self::MCP_MUTATION_TOOLS_PRIVILEGE,
            ],
            dependencies: [$mcpServerPermission],
            childFeaturePermissions: $mcpToolPermissions,
        );
        $this->mcpServerFeaturePermission = $mcpServerPermission;
        $this->mcpMutationToolFeaturePermissions = [
            $mcpMutationToolsPermission,
            ...$mcpToolPermissions,
        ];

        $mcpMutationToolPermissions = [];
        if ($mcpToolAvailabilityService->isMutationToolsFeatureActive()) {
            $mcpMutationToolPermissions = [$mcpMutationToolsPermission];
        }
        $chatPermission = new FeaturePermission(
            technicalName: self::CHAT_PRIVILEGE,
            translatedName: new Translation(
                german: 'Chat',
                english: 'Chat',
            ),
            privileges: [
                self::CHAT_PRIVILEGE,
            ],
            dependencies: [$mcpServerPermission],
        );
        $knowledgeBasePermissions = [];
        // The Administration offers the knowledge base only within the chat, so the permission follows the chat flag.
        if ($featureFlagService->isActive(ChatProductionFeatureFlag::NAME)) {
            $knowledgeBasePermissions = [
                new FeaturePermission(
                    technicalName: self::KNOWLEDGE_PRIVILEGE,
                    translatedName: new Translation(
                        german: 'Wissen',
                        english: 'Knowledge',
                    ),
                    privileges: [
                        self::KNOWLEDGE_PRIVILEGE,
                    ],
                    dependencies: [$chatPermission],
                ),
            ];
        }

        parent::__construct([
            new FeatureCategory(
                technicalName: self::CATEGORY_TECHNICAL_NAME,
                translatedName: new Translation(
                    german: "Pickware\u{00A0}AI",
                    english: "Pickware\u{00A0}AI",
                ),
                featurePermissions: [
                    $mcpServerPermission,
                    $chatPermission,
                    new FeaturePermission(
                        technicalName: self::INBOX_PRIVILEGE,
                        translatedName: new Translation(
                            german: 'Posteingang',
                            english: 'Inbox',
                        ),
                        privileges: [
                            self::INBOX_PRIVILEGE,
                            InboxMessageDefinition::ENTITY_NAME . ':read',
                            InboxMessageDefinition::ENTITY_NAME . ':update',
                            InboxMessageActionDefinition::ENTITY_NAME . ':read',
                            InboxMessageActionDefinition::ENTITY_NAME . ':update',
                            InboxMessageContextElementDefinition::ENTITY_NAME . ':read',
                            InboxMessageStepDefinition::ENTITY_NAME . ':read',
                            // The message list associates, filters and sorts on these, and
                            // AclCriteriaValidator requires a read privilege per referenced entity.
                            AgentDefinition::ENTITY_NAME . ':read',
                            StateMachineStateDefinition::ENTITY_NAME . ':read',
                            UserDefinition::ENTITY_NAME . ':read',
                            StateMachineHistoryDefinition::ENTITY_NAME . ':create',
                        ],
                        dependencies: [$chatPermission],
                    ),
                    new FeaturePermission(
                        technicalName: self::AGENTS_PRIVILEGE,
                        translatedName: new Translation(
                            german: 'Agenten',
                            english: 'Agents',
                        ),
                        privileges: [
                            self::AGENTS_PRIVILEGE,
                            AgentDefinition::ENTITY_NAME . ':read',
                            AgentDefinition::ENTITY_NAME . ':create',
                            AgentDefinition::ENTITY_NAME . ':update',
                        ],
                        dependencies: [$chatPermission],
                    ),
                    ...$knowledgeBasePermissions,
                    ...$mcpMutationToolPermissions,
                ],
            ),
        ]);
    }

    public function getMcpServerFeaturePermission(): FeaturePermission
    {
        return $this->mcpServerFeaturePermission;
    }

    /**
     * The MCP mutation tools permission and the permission of every mutation tool nested below it, whether or not the
     * feature flag that decides they are offered in the role editor is active: the role a bundle ships must cover the
     * tools of its installation, no matter when that flag is switched.
     *
     * @return list<FeaturePermission>
     */
    public function getMcpMutationToolFeaturePermissions(): array
    {
        return $this->mcpMutationToolFeaturePermissions;
    }
}
