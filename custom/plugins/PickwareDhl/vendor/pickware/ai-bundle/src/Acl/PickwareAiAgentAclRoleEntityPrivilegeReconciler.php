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

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class PickwareAiAgentAclRoleEntityPrivilegeReconciler
{
    public const INTERNAL_SYSTEM_CONFIG_DOMAIN = 'PickwareAiBundle.internal';
    public const ENTITY_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY = self::INTERNAL_SYSTEM_CONFIG_DOMAIN
        . '.agentAclRoleEntityNameSnapshot';
    public const READ_ONLY_TOOL_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY = self::INTERNAL_SYSTEM_CONFIG_DOMAIN
        . '.agentAclRoleReadOnlyToolNameSnapshot';

    public function __construct(
        private readonly PickwareAiAgentAclRoleFactory $aclRoleFactory,
        private readonly McpToolAclPrivilegeCollector $mcpToolAclPrivilegeCollector,
        private readonly EntityManager $entityManager,
        private readonly SystemConfigService $systemConfigService,
        private readonly Connection $connection,
    ) {}

    public function reconcile(Context $context): void
    {
        $context->scope(Context::SYSTEM_SCOPE, function(Context $context): void {
            // Locking the role rows makes a concurrent reconciliation wait, so the snapshots it reads afterwards
            // already contain the names this one granted, but only while no plain read comes before the locks:
            // the first plain read pins what the transaction sees of the snapshots.
            $this->entityManager->runInTransactionWithRetry(function() use ($context): void {
                $privilegesByAclRoleId = $this->lockAndReadPrivilegesOfAclRoles($this->findAgentAclRoleIds());
                if ($privilegesByAclRoleId === []) {
                    return;
                }

                $registeredEntityNames = $this->aclRoleFactory->getRegisteredEntityNames();
                /** @var list<string>|null $snapshottedEntityNames */
                $snapshottedEntityNames = $this->systemConfigService->get(
                    self::ENTITY_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY,
                );
                $snapshottedEntityNames ??= [];
                // A name that is snapshotted but no longer registered stays in its snapshot: its privileges were
                // granted once already, so granting them again after a plugin reinstallation would undo an
                // administrator's removal of them.
                $newEntityNames = array_values(array_diff($registeredEntityNames, $snapshottedEntityNames));

                // Only read-only tools are granted: a tool that changes the shop stays with the administrator to grant.
                $readOnlyToolNames = array_column(
                    array_filter(
                        $this->mcpToolAclPrivilegeCollector->collectToolsRequiringAclPrivileges(),
                        fn(array $tool): bool => $tool['readOnly'],
                    ),
                    'name',
                );
                /** @var list<string>|null $snapshottedReadOnlyToolNames */
                $snapshottedReadOnlyToolNames = $this->systemConfigService->get(
                    self::READ_ONLY_TOOL_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY,
                );
                $isReadOnlyToolNameSnapshotMissing = $snapshottedReadOnlyToolNames === null;
                $snapshottedReadOnlyToolNames ??= [];
                $newToolNames = array_values(array_diff($readOnlyToolNames, $snapshottedReadOnlyToolNames));

                if ($newEntityNames === [] && $newToolNames === [] && !$isReadOnlyToolNameSnapshotMissing) {
                    return;
                }

                $newReadPrivileges = $this->aclRoleFactory->getReadPrivilegesForEntityNames($newEntityNames);
                $newAgentToolPrivileges = $this->aclRoleFactory->getAgentToolPrivileges($newToolNames);
                $newReviewToolPrivileges = $this->aclRoleFactory->getReviewToolPrivileges($newToolNames);
                $reviewAclRoleId = Uuid::fromBytesToHex(PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN);
                $payloads = [];
                foreach ($privilegesByAclRoleId as $lockedAclRoleId => $privileges) {
                    $newPrivileges = [
                        ...$newReadPrivileges,
                        ...($lockedAclRoleId === $reviewAclRoleId ? $newReviewToolPrivileges : $newAgentToolPrivileges),
                    ];
                    $missingPrivileges = array_values(array_unique(array_diff($newPrivileges, $privileges)));
                    if ($missingPrivileges !== []) {
                        $payloads[] = [
                            'id' => $lockedAclRoleId,
                            'privileges' => [
                                ...$privileges,
                                ...$missingPrivileges,
                            ],
                        ];
                    }
                }
                $this->entityManager->update(AclRoleDefinition::class, $payloads, $context);

                $this->extendSnapshot(self::ENTITY_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY, $snapshottedEntityNames, $registeredEntityNames);
                $this->extendSnapshot(
                    self::READ_ONLY_TOOL_NAME_SNAPSHOT_SYSTEM_CONFIG_KEY,
                    $snapshottedReadOnlyToolNames,
                    $readOnlyToolNames,
                );
            });
        });
    }

    /**
     * @param list<string> $snapshottedNames
     * @param list<string> $currentNames
     */
    private function extendSnapshot(string $systemConfigKey, array $snapshottedNames, array $currentNames): void
    {
        $updatedSnapshot = array_values(array_unique([
            ...$snapshottedNames,
            ...$currentNames,
        ]));
        sort($updatedSnapshot);
        $this->systemConfigService->set($systemConfigKey, $updatedSnapshot);
    }

    /**
     * Read by the locking statement itself, because a plain read may return a snapshot from before an administrator's concurrent change.
     *
     * @param list<string> $aclRoleIds
     * @return array<string, list<string>>
     */
    private function lockAndReadPrivilegesOfAclRoles(array $aclRoleIds): array
    {
        if ($aclRoleIds === []) {
            return [];
        }

        /** @var list<array{id: string, privileges: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`id`)) AS `id`, `privileges` FROM `acl_role` WHERE `id` IN (:ids) FOR UPDATE',
            ['ids' => array_map(Uuid::fromHexToBytes(...), $aclRoleIds)],
            ['ids' => ArrayParameterType::BINARY],
        );

        $privilegesByAclRoleId = [];
        foreach ($rows as $row) {
            /** @var list<string> $privileges */
            $privileges = Json::decodeToArray($row['privileges']);
            $privilegesByAclRoleId[$row['id']] = $privileges;
        }

        return $privilegesByAclRoleId;
    }

    /**
     * The review role is the role of the Pickware agent.
     *
     * @return list<string>
     */
    private function findAgentAclRoleIds(): array
    {
        /** @var list<string> $aclRoleIds */
        $aclRoleIds = $this->connection->fetchFirstColumn(
            'SELECT LOWER(HEX(`acl_role_id`)) FROM `pickware_ai_agent` WHERE `acl_role_id` IS NOT NULL FOR UPDATE',
        );

        return $aclRoleIds;
    }
}
