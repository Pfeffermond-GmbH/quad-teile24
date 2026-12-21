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
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleWriteRestrictorSubscriber;
use Pickware\AiBundle\Installation\Steps\ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\InstallationLibrary\AclRole\AclRole;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Writes in the system scope: creating an agent must not require the privilege to manage integrations and roles.
 */
class AgentIntegrationProvisioner
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly FeatureFlagService $featureFlagService,
        // Lazy: the factory collects every MCP tool, and agent tools depend on this provisioner through the AgentService.
        #[Autowire(lazy: true)]
        private readonly PickwareAiAgentAclRoleFactory $aclRoleFactory,
        private readonly PickwareAiAgentAclRoleWriteRestrictorSubscriber $writeRestrictor,
        private readonly Connection $connection,
    ) {}

    /**
     * Shopware stores the secret access key hashed, so the returned credentials are the only time it can be read.
     *
     * @throws AgentException
     */
    public function provision(Translation $agentLabel, Context $context): AgentIntegration
    {
        $this->assertAgentsFeatureIsActive();

        return $this->issue($this->aclRoleFactory->createAgentAclRole($agentLabel), $context);
    }

    /**
     * For an agent that has been calling with the shared agent runtime integration: its role starts with what the
     * shared role grants except what only tools hidden from agents grant, so a permission a merchant removed there
     * stays removed. Once the shared role has become the read-only review role, it no longer holds what an agent is
     * granted, so the role starts with the default.
     *
     * @throws AgentException
     */
    public function provisionSucceedingSharedIntegration(Translation $agentLabel, Context $context): AgentIntegration
    {
        $this->assertAgentsFeatureIsActive();

        /** @var AclRoleEntity $sharedAclRole */
        $sharedAclRole = $context->scope(
            Context::SYSTEM_SCOPE,
            fn(Context $systemContext) => $this->entityManager->getByPrimaryKey(
                AclRoleDefinition::class,
                Uuid::fromBytesToHex(PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN),
                $systemContext,
            ),
        );
        // Checked after reading the role: the conversion commits the marker together with the role's privileges.
        if (ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep::isComplete($this->connection)) {
            return $this->provision($agentLabel, $context);
        }
        $aclRole = $this->aclRoleFactory->createAgentAclRoleWithPrivileges(
            $agentLabel,
            array_values(array_diff($sharedAclRole->getPrivileges(), $this->aclRoleFactory->getPrivilegesOnlyHiddenToolsGrant())),
        );

        return $this->issue($aclRole, $context);
    }

    public function rename(string $integrationId, ?string $aclRoleId, Translation $agentLabel, Context $context): void
    {
        $name = $this->aclRoleFactory->createAgentAclRoleName($agentLabel);
        $context->scope(Context::SYSTEM_SCOPE, fn(Context $systemContext) => $this->entityManager->runInTransactionWithRetry(function() use ($integrationId, $aclRoleId, $name, $systemContext): void {
            $this->entityManager->update(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $integrationId,
                        'label' => $name,
                    ],
                ],
                $systemContext,
            );
            if ($aclRoleId !== null) {
                $this->entityManager->update(
                    AclRoleDefinition::class,
                    [
                        [
                            'id' => $aclRoleId,
                            'name' => $name,
                        ],
                    ],
                    $systemContext,
                );
            }
        }));
    }

    public function remove(string $integrationId, ?string $aclRoleId, Context $context): void
    {
        $this->writeRestrictor->runWithAgentIdentityRemovalAllowed(
            fn() => $context->scope(Context::SYSTEM_SCOPE, fn(Context $systemContext) => $this->entityManager->runInTransactionWithRetry(function() use ($integrationId, $aclRoleId, $systemContext): void {
                $this->entityManager->delete(IntegrationDefinition::class, [$integrationId], $systemContext);
                if ($aclRoleId !== null) {
                    $this->entityManager->delete(AclRoleDefinition::class, [$aclRoleId], $systemContext);
                }
            })),
        );
    }

    private function issue(AclRole $aclRole, Context $context): AgentIntegration
    {
        $agentIntegration = new AgentIntegration(
            Uuid::randomHex(),
            Uuid::randomHex(),
            new AgentRuntimeCredentials(
                AccessKeyHelper::generateAccessKey('integration'),
                AccessKeyHelper::generateSecretAccessKey(),
            ),
        );

        $context->scope(Context::SYSTEM_SCOPE, fn(Context $systemContext) => $this->entityManager->runInTransactionWithRetry(function() use ($aclRole, $agentIntegration, $systemContext): void {
            $this->entityManager->create(
                AclRoleDefinition::class,
                [
                    [
                        'id' => $agentIntegration->getAclRoleId(),
                        'name' => $aclRole->getName(),
                        'privileges' => $aclRole->getPrivileges(),
                        'description' => $aclRole->getDescription(),
                    ],
                ],
                $systemContext,
            );
            $this->entityManager->create(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $agentIntegration->getIntegrationId(),
                        'label' => $aclRole->getName(),
                        'accessKey' => $agentIntegration->getCredentials()->accessKey,
                        'secretAccessKey' => $agentIntegration->getCredentials()->secretAccessKey,
                        'aclRoles' => [
                            ['id' => $agentIntegration->getAclRoleId()],
                        ],
                    ],
                ],
                $systemContext,
            );
        }));

        return $agentIntegration;
    }

    private function assertAgentsFeatureIsActive(): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw AgentException::agentsFeatureIsNotActive();
        }
    }
}
