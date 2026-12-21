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

class Migration1797250160GrantTranslationReadPrivilegesToAgentAclRoles extends MigrationStep
{
    // The entity families agent roles never read, even where an administrator granted the translated entity
    private const SECURITY_CRITICAL_ENTITY_NAME_PREFIXES = [
        'acl',
        'app',
        'integration',
        'user',
    ];

    public function getCreationTimestamp(): int
    {
        return 1797250160;
    }

    /**
     * Agent roles used to leave out translation entities, which a search that loads translations needs. A role gets the
     * read privilege of a translation entity only where it still reads the translated entity, so an entity an
     * administrator took away stays away, and so does every security critical one.
     */
    public function update(Connection $connection): void
    {
        $connection->transactional(function(Connection $connection): void {
            /** @var list<string> $translationTableNames */
            $translationTableNames = $connection->fetchFirstColumn(
                <<<'SQL'
                    SELECT `TABLE_NAME`
                    FROM `information_schema`.`TABLES`
                    WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` LIKE '%\_translation'
                    SQL,
            );
            $translationTableNames = array_flip($translationTableNames);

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
                $missingPrivileges = [];
                foreach ($privileges as $privilege) {
                    if (!str_ends_with($privilege, ':read')) {
                        continue;
                    }
                    $entityName = mb_substr($privilege, 0, -mb_strlen(':read'));
                    $translationEntityName = $entityName . '_translation';
                    if (
                        isset($translationTableNames[$translationEntityName])
                        && !in_array(explode('_', $entityName)[0], self::SECURITY_CRITICAL_ENTITY_NAME_PREFIXES, true)
                    ) {
                        $missingPrivileges[] = $translationEntityName . ':read';
                    }
                }
                $missingPrivileges = array_values(array_diff(array_unique($missingPrivileges), $privileges));
                if ($missingPrivileges === []) {
                    continue;
                }
                $privilegesCases[] = sprintf('WHEN :id%1$d THEN :privileges%1$d', $index);
                $parameters['id' . $index] = $row['id'];
                $parameters['privileges' . $index] = Json::stringify([
                    ...$privileges,
                    ...$missingPrivileges,
                ]);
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
