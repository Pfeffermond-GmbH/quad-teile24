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
use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityPreWriteValidationEventDispatcher;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclUserRoleDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PickwareAiAgentAclRoleWriteRestrictorSubscriber implements EventSubscriberInterface
{
    private bool $isAgentIdentityRemovalAllowed = false;

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EntityPreWriteValidationEventDispatcher::getEventName(AclRoleDefinition::ENTITY_NAME) => 'restrictWrite',
            EntityPreWriteValidationEventDispatcher::getEventName(AclUserRoleDefinition::ENTITY_NAME) => 'restrictWrite',
            EntityPreWriteValidationEventDispatcher::getEventName(IntegrationDefinition::ENTITY_NAME) => 'restrictWrite',
        ];
    }

    /**
     * Allows deleting the agent ACL roles and the integrations of the agents.
     *
     * @template ReturnValue
     * @param callable():ReturnValue $callback
     * @return ReturnValue
     */
    public function runWithAgentIdentityRemovalAllowed(callable $callback): mixed
    {
        $wasAgentIdentityRemovalAllowed = $this->isAgentIdentityRemovalAllowed;
        $this->isAgentIdentityRemovalAllowed = true;
        try {
            return $callback();
        } finally {
            $this->isAgentIdentityRemovalAllowed = $wasAgentIdentityRemovalAllowed;
        }
    }

    /**
     * A role or integration is an agent's for as long as an agent references it: the Pickware agent references the
     * review role and the shared integration, and a provisioning that never reached its agent leaves an unreferenced
     * pair behind, which can be deleted.
     */
    public function restrictWrite(EntityPreWriteValidationEvent $event): void
    {
        $commands = $event->getCommands();
        $aclRoleIdsReferencedByAgents = $this->findIdsReferencedByAgents('acl_role_id', [
            ...$this->getPrimaryKeyValues($commands, AclRoleDefinition::ENTITY_NAME, 'id', onlyDeletions: true),
            ...$this->getPrimaryKeyValues($commands, AclUserRoleDefinition::ENTITY_NAME, 'acl_role_id', onlyDeletions: false),
        ]);
        $integrationIdsReferencedByAgents = $this->findIdsReferencedByAgents(
            'integration_id',
            $this->getPrimaryKeyValues($commands, IntegrationDefinition::ENTITY_NAME, 'id', onlyDeletions: true),
        );

        $errors = new JsonApiErrors();
        foreach ($commands as $command) {
            if ($this->isAgentIdentityRemovalAllowed && $command instanceof DeleteCommand) {
                continue;
            }

            $entityName = $command->getEntityName();
            if (
                $entityName === AclRoleDefinition::ENTITY_NAME
                && $command instanceof DeleteCommand
                && in_array($command->getPrimaryKey()['id'], $aclRoleIdsReferencedByAgents, true)
            ) {
                $errors->addError($this->createAgentAclRoleIsProtectedError());
            }

            if (
                $entityName === AclUserRoleDefinition::ENTITY_NAME
                && in_array($command->getPrimaryKey()['acl_role_id'], $aclRoleIdsReferencedByAgents, true)
            ) {
                $errors->addError($this->createAgentAclRoleIsProtectedError());
            }

            if (
                $entityName === IntegrationDefinition::ENTITY_NAME
                && $command instanceof DeleteCommand
                && in_array($command->getPrimaryKey()['id'], $integrationIdsReferencedByAgents, true)
            ) {
                $errors->addError(new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'The integration of a Pickware AI agent is protected',
                        'de' => 'Die Integration eines Pickware KI-Agenten ist geschützt',
                    ],
                    'detail' => [
                        'en' => 'The integration of a Pickware AI agent is deleted together with its agent.',
                        'de' => 'Die Integration eines Pickware KI-Agenten wird zusammen mit dem Agenten gelöscht.',
                    ],
                ]));
            }
        }

        if (count($errors) === 0) {
            return;
        }

        throw new PickwareAiAgentAclRoleValidationException($errors);
    }

    /**
     * @param array<WriteCommand> $commands
     * @return list<string>
     */
    private function getPrimaryKeyValues(array $commands, string $entityName, string $primaryKeyColumnName, bool $onlyDeletions): array
    {
        $values = [];
        foreach ($commands as $command) {
            if (
                $command->getEntityName() === $entityName
                && (!$onlyDeletions || $command instanceof DeleteCommand)
            ) {
                $values[] = $command->getPrimaryKey()[$primaryKeyColumnName];
            }
        }

        return $values;
    }

    /**
     * @param list<string> $idsBin
     * @return list<string>
     */
    private function findIdsReferencedByAgents(string $columnName, array $idsBin): array
    {
        if ($idsBin === []) {
            return [];
        }

        /** @var list<string> $referencedIdsBin */
        $referencedIdsBin = $this->connection->fetchFirstColumn(
            sprintf('SELECT `%1$s` FROM `pickware_ai_agent` WHERE `%1$s` IN (:ids)', $columnName),
            ['ids' => array_values(array_unique($idsBin))],
            ['ids' => ArrayParameterType::BINARY],
        );

        return $referencedIdsBin;
    }

    private function createAgentAclRoleIsProtectedError(): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'The Pickware AI agent role is protected',
                'de' => 'Die Rolle des Pickware KI-Agenten ist geschützt',
            ],
            'detail' => [
                'en' => 'The Pickware AI agent ACL role must not be deleted or assigned to a user.',
                'de' => 'Die ACL-Rolle des Pickware KI-Agenten darf nicht gelöscht oder einem Benutzer zugewiesen werden.',
            ],
        ]);
    }
}
