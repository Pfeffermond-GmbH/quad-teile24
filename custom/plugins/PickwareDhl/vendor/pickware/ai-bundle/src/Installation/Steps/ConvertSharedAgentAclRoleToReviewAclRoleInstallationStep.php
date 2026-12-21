<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Installation\Steps;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\AiBundle\Agent\AgentIntegrationResolver;
use Pickware\AiBundle\Agent\AgentRuntimeIntegrationProvisioner;
use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Runs once, so an administrator who grants the review role a privilege again afterwards keeps it, and only once
 * no agent waits for an integration of its own any more: until then agents call with the shared role and need what it
 * grants them.
 */
class ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep
{
    public const COMPLETE_CONFIG_KEY = 'PickwareAiBundle.internal.sharedAgentAclRoleConvertedToReviewAclRole';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly SystemConfigService $systemConfigService,
        private readonly PickwareAiAgentAclRoleFactory $aclRoleFactory,
        private readonly AgentIntegrationResolver $agentIntegrationResolver,
        private readonly Connection $connection,
    ) {}

    public function execute(Context $context): void
    {
        if (
            $this->systemConfigService->get(self::COMPLETE_CONFIG_KEY) === true
            || $this->agentIntegrationResolver->isAnyAgentWaitingForOwnIntegration()
        ) {
            return;
        }

        $this->entityManager->runInTransactionWithRetry(function() use ($context): void {
            $aclRoleId = Uuid::fromBytesToHex(PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN);
            // The installer and the backfill may race: a late run must not revoke what was granted again since.
            $this->connection->executeQuery(
                'SELECT `id` FROM `acl_role` WHERE `id` = :id FOR UPDATE',
                ['id' => PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN],
            );
            if (self::isComplete($this->connection)) {
                return;
            }

            $reviewAclRole = $this->aclRoleFactory->createReviewAclRole();
            /** @var AclRoleEntity|null $aclRole */
            $aclRole = $this->entityManager->findByPrimaryKey(AclRoleDefinition::class, $aclRoleId, $context);
            if ($aclRole !== null) {
                $this->entityManager->update(
                    AclRoleDefinition::class,
                    [
                        [
                            'id' => $aclRoleId,
                            'name' => $reviewAclRole->getName(),
                            'description' => $reviewAclRole->getDescription(),
                            'privileges' => array_values(array_diff(
                                $aclRole->getPrivileges(),
                                $this->aclRoleFactory->getPrivilegesExclusiveToAgents(),
                            )),
                        ],
                    ],
                    $context,
                );
            }

            $integrationId = Uuid::fromBytesToHex(AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN);
            if ($this->entityManager->findByPrimaryKey(IntegrationDefinition::class, $integrationId, $context) !== null) {
                $this->entityManager->update(
                    IntegrationDefinition::class,
                    [
                        [
                            'id' => $integrationId,
                            'label' => $reviewAclRole->getName(),
                        ],
                    ],
                    $context,
                );
            }

            $this->systemConfigService->set(self::COMPLETE_CONFIG_KEY, true);
        });
    }

    /**
     * Read past the system config cache: the conversion commits this marker together with the shared role's privileges.
     */
    public static function isComplete(Connection $connection): bool
    {
        $value = $connection->fetchOne(
            'SELECT `configuration_value` FROM `system_config` WHERE `configuration_key` = :key AND `sales_channel_id` IS NULL',
            ['key' => self::COMPLETE_CONFIG_KEY],
        );

        return is_string($value) && (Json::decodeToArray($value)['_value'] ?? null) === true;
    }
}
