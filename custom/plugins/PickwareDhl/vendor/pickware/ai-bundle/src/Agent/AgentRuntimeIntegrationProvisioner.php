<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationDefinition;

class AgentRuntimeIntegrationProvisioner
{
    // A static "magic" uuid finds this integration; spelling it as readable 16 character binary makes its purpose visible in the database.
    public const AGENT_RUNTIME_INTEGRATION_ID_BIN = '_pckwr_ai_agtint';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly FeatureFlagService $featureFlagService,
        private readonly Connection $connection,
    ) {}

    // Shopware stores the secret access key hashed, so provisioning again must issue a new secret instead of returning the existing one.
    public function provision(Context $context): AgentRuntimeCredentials
    {
        // Guarded here and not only at the caller, so an unguarded caller cannot mint privileged credentials while the feature is switched off.
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw AgentException::agentsFeatureIsNotActive();
        }

        $accessKey = AccessKeyHelper::generateAccessKey('integration');
        $secretAccessKey = AccessKeyHelper::generateSecretAccessKey();

        // Deliberately written in the caller's context: the credentials read the whole shop, so the caller must be allowed to create an integration.
        // The `admin` flag is left out: it is the only integration field demanding the system scope, and already defaults to false.
        $this->entityManager->runInTransactionWithRetry(function() use ($accessKey, $secretAccessKey, $context): void {
            $this->entityManager->upsert(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $this->getIntegrationId(),
                        'label' => PickwareAiAgentAclRoleFactory::PICKWARE_AI_REVIEW_ACL_ROLE_NAME,
                        'accessKey' => $accessKey,
                        'secretAccessKey' => $secretAccessKey,
                        'aclRoles' => [
                            ['id' => Uuid::fromBytesToHex(PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN)],
                        ],
                    ],
                ],
                $context,
            );
            // Through SQL: the Pickware agent is protected against writes through the DAL.
            $this->connection->executeStatement(
                'UPDATE `pickware_ai_agent` SET `integration_id` = :integrationId WHERE `id` = :pickwareAgentId',
                [
                    'integrationId' => self::AGENT_RUNTIME_INTEGRATION_ID_BIN,
                    'pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN,
                ],
            );
        });

        return new AgentRuntimeCredentials($accessKey, $secretAccessKey);
    }

    public function getIntegrationId(): string
    {
        return Uuid::fromBytesToHex(self::AGENT_RUNTIME_INTEGRATION_ID_BIN);
    }
}
