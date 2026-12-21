<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Migration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1797000902RemoveHiddenMcpToolPrivilegesFromAgentAclRoles extends MigrationStep
{
    // What only the MCP tools hidden from agents grant. Agent roles used to be granted every tool's permission.
    private const HIDDEN_TOOL_PRIVILEGES = [
        'pickware_ai_agent:update',
        'pickware_ai_mcp_tool_set_agent_activation',
        'pickware_ai_mcp_tool_set_agent_activation.creator',
        'pickware_ai_mcp_tool_set_agent_activation.deleter',
        'pickware_ai_mcp_tool_set_agent_activation.editor',
        'pickware_ai_mcp_tool_set_agent_activation.viewer',
        'pickware_ai_mcp_tool_trigger_agent',
        'pickware_ai_mcp_tool_trigger_agent.creator',
        'pickware_ai_mcp_tool_trigger_agent.deleter',
        'pickware_ai_mcp_tool_trigger_agent.editor',
        'pickware_ai_mcp_tool_trigger_agent.viewer',
    ];

    public function getCreationTimestamp(): int
    {
        return 1797000902;
    }

    /**
     * Agent roles are bounded by the number of agents, so their privileges are filtered in PHP: a JSON_TABLE rewrite
     * compares case- and padding-insensitively, truncates or drops long entries, and fails on older MySQL 8.0 versions.
     */
    public function update(Connection $connection): void
    {
        $connection->transactional(function(Connection $connection): void {
            // The shared role counts as well: agents that have no integration of their own yet still call with it
            /** @var list<array{id: string, privileges: string}> $rows */
            $rows = $connection->fetchAllAssociative(
                <<<'SQL'
                    SELECT `acl_role`.`id`, `acl_role`.`privileges`
                    FROM `acl_role`
                    WHERE
                        `acl_role`.`id` = :sharedAgentAclRoleId
                        OR `acl_role`.`id` IN (SELECT `acl_role_id` FROM `pickware_ai_agent` WHERE `acl_role_id` IS NOT NULL)
                    FOR UPDATE
                    SQL,
                ['sharedAgentAclRoleId' => PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN],
            );

            $privilegesCases = [];
            $parameters = [];
            $ids = [];
            foreach ($rows as $index => $row) {
                /** @var list<string> $privileges */
                $privileges = Json::decodeToArray($row['privileges']);
                $remainingPrivileges = array_values(array_diff($privileges, self::HIDDEN_TOOL_PRIVILEGES));
                if (count($remainingPrivileges) === count($privileges)) {
                    continue;
                }
                $privilegesCases[] = sprintf('WHEN :id%1$d THEN :privileges%1$d', $index);
                $parameters['id' . $index] = $row['id'];
                $parameters['privileges' . $index] = Json::stringify($remainingPrivileges);
                $ids[] = $row['id'];
            }
            if ($privilegesCases === []) {
                return;
            }

            $connection->executeStatement(
                sprintf(
                    <<<'SQL'
                        UPDATE `acl_role`
                        SET
                            `privileges` = CASE `id` %s END,
                            `updated_at` = UTC_TIMESTAMP(3)
                        WHERE `id` IN (:ids)
                        SQL,
                    implode(' ', $privilegesCases),
                ),
                [
                    ...$parameters,
                    'ids' => $ids,
                ],
                ['ids' => ArrayParameterType::BINARY],
            );
        });
    }

    public function updateDestructive(Connection $connection): void {}
}
