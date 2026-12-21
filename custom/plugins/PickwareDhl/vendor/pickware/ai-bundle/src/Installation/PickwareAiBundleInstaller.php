<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Installation;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleEntityPrivilegeReconciler;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleWriteRestrictorSubscriber;
use Pickware\AiBundle\Acl\PickwareAiUsersAndPermissionsAclPrivileges;
use Pickware\AiBundle\Agent\AgentIntegrationResolver;
use Pickware\AiBundle\Agent\AgentRuntimeIntegrationProvisioner;
use Pickware\AiBundle\Agent\IntegrationBackfill\AgentIntegrationBackfillService;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningEnqueuer;
use Pickware\AiBundle\Inbox\InboxMessageNumberRange;
use Pickware\AiBundle\Inbox\InboxMessageStateMachine;
use Pickware\AiBundle\Installation\Steps\ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep;
use Pickware\AiBundle\Installation\Steps\LinkPickwareAgentToSharedIdentitiesInstallationStep;
use Pickware\DalBundle\DefaultTranslationProvider;
use Pickware\DalBundle\EntityManager;
use Pickware\InstallationLibrary\AclRole\AclRolePrivilegeEnricher;
use Pickware\InstallationLibrary\NumberRange\NumberRangeInstaller;
use Pickware\InstallationLibrary\StateMachine\StateMachineInstaller;
use Pickware\InstallationLibrary\SystemConfig\SystemConfigUninstaller;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Throwable;

class PickwareAiBundleInstaller
{
    private StateMachineInstaller $stateMachineInstaller;
    private NumberRangeInstaller $numberRangeInstaller;
    private SystemConfigUninstaller $systemConfigUninstaller;
    private EntityManager $entityManager;
    private Connection $connection;
    private SystemConfigService $systemConfigService;
    private ContainerInterface $container;

    private function __construct() {}

    public static function initFromContainer(ContainerInterface $container): self
    {
        $self = new self();

        /** @var Connection $connection */
        $connection = $container->get(Connection::class);
        $defaultTranslationProvider = new DefaultTranslationProvider($container, $connection);
        $entityManager = new EntityManager(
            container: $container,
            db: $connection,
            defaultTranslationProvider: $defaultTranslationProvider,
            entityDefinitionQueryHelper: new EntityDefinitionQueryHelper(),
            definitionRegistry: $container->get(DefinitionInstanceRegistry::class),
        );
        $self->stateMachineInstaller = new StateMachineInstaller($entityManager);
        $self->numberRangeInstaller = new NumberRangeInstaller($entityManager);
        $self->systemConfigUninstaller = new SystemConfigUninstaller($connection);
        $self->entityManager = $entityManager;
        $self->connection = $connection;
        /** @var SystemConfigService $systemConfigService */
        $systemConfigService = $container->get(SystemConfigService::class);
        $self->systemConfigService = $systemConfigService;

        $self->container = $container;

        return $self;
    }

    public function install(InstallContext $installContext): void
    {
        $installContext->getContext()->scope(Context::SYSTEM_SCOPE, function(Context $context): void {
            $this->stateMachineInstaller->ensureStateMachine(new InboxMessageStateMachine(), $context);
            $this->numberRangeInstaller->ensureNumberRange(new InboxMessageNumberRange(), $context);
            (new AclRolePrivilegeEnricher($this->entityManager))->ensureAdditionalPrivileges(
                $context,
                PickwareAiUsersAndPermissionsAclPrivileges::getMappings(),
            );
        });
    }

    /**
     * The review ACL role is built from the MCP tools the installation ships, which only exist in the
     * container once a plugin having this bundle is active — during `install()` this bundle's own
     * services are not registered yet.
     */
    public function onAfterActivate(InstallContext $installContext): void
    {
        $this->install($installContext);

        // Apart from its one-time conversion into the review role, the role is only ever created, never rewritten:
        // changes an administrator makes to it survive every plugin update, and the privileges of an MCP tool that ships
        // later reach it through a migration of its own. Creating or converting it must never be what stops an
        // activation, so a failure is logged and left for the next one.
        $installContext->getContext()->scope(Context::SYSTEM_SCOPE, function(Context $context): void {
            try {
                /** @var PickwareAiAgentAclRoleFactory $aclRoleFactory */
                $aclRoleFactory = $this->container->get(PickwareAiAgentAclRoleFactory::class);
                $this->ensureReviewAclRoleExists($aclRoleFactory, $context);
            } catch (Throwable $exception) {
                $this->logAgentAclRoleCreationFailure($exception);
            }
        });
        (new LinkPickwareAgentToSharedIdentitiesInstallationStep($this->connection))->execute();

        /** @var AgentIntegrationBackfillService $agentIntegrationBackfillService */
        $agentIntegrationBackfillService = $this->container->get(AgentIntegrationBackfillService::class);
        $agentIntegrationBackfillService->startBackfill();

        $agentIntegrationResolver = new AgentIntegrationResolver($this->connection);

        $installContext->getContext()->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($agentIntegrationResolver): void {
            try {
                /** @var PickwareAiAgentAclRoleFactory $aclRoleFactory */
                $aclRoleFactory = $this->container->get(PickwareAiAgentAclRoleFactory::class);
                (new ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep(
                    $this->entityManager,
                    $this->systemConfigService,
                    $aclRoleFactory,
                    $agentIntegrationResolver,
                    $this->connection,
                ))->execute($context);
            } catch (Throwable $exception) {
                $this->logAgentAclRoleCreationFailure($exception);
            }
        });

        // A shop whose tenant still serves never publishes again on its own, so its tenant would stay unconfirmed and open
        // to any credential of the shop. Queued, so a slow or unreachable agents platform cannot hold up the update.
        try {
            /** @var AgentRuntimeTenantProvisioningEnqueuer $tenantProvisioningEnqueuer */
            $tenantProvisioningEnqueuer = $this->container->get(AgentRuntimeTenantProvisioningEnqueuer::class);
            $tenantProvisioningEnqueuer->enqueueIfNeeded();
        } catch (Throwable $exception) {
            $this->logError('Queueing the Pickware AI tenant provisioning failed. It runs with the next agent change.', $exception);
        }
    }

    /**
     * Found by its id rather than its name, which an administrator may have changed.
     */
    private function ensureReviewAclRoleExists(PickwareAiAgentAclRoleFactory $aclRoleFactory, Context $context): void
    {
        $aclRoleId = Uuid::fromBytesToHex(PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN);
        if ($this->entityManager->findByPrimaryKey(AclRoleDefinition::class, $aclRoleId, $context) !== null) {
            return;
        }

        $reviewAclRole = $aclRoleFactory->createReviewAclRole();
        $this->entityManager->create(
            AclRoleDefinition::class,
            [
                [
                    'id' => $aclRoleId,
                    'name' => $reviewAclRole->getName(),
                    'privileges' => $reviewAclRole->getPrivileges(),
                    'description' => $reviewAclRole->getDescription(),
                ],
            ],
            $context,
        );
    }

    /**
     * Resolved here rather than in the constructor: the plugin container exposes very few services
     * publicly, and a logger that cannot be reached must not be what turns a logged failure into a
     * failed activation.
     */
    private function logAgentAclRoleCreationFailure(Throwable $exception): void
    {
        $this->logError('Creating the Pickware AI review ACL role failed. It is created on the next activation.', $exception);
    }

    private function logError(string $message, Throwable $exception): void
    {
        try {
            /** @var LoggerInterface $logger */
            $logger = $this->container->get('pickware_ai.logger_public');
            $logger->error($message, ['exception' => $exception]);
        } catch (Throwable $loggingException) {
            // Nothing left to report with, and whatever failed is repeated later anyway.
            unset($loggingException);
        }
    }

    /**
     * Reads which roles and integrations are the agents' from `pickware_ai_agent`, so it runs before that table is
     * dropped. The shared integration is not deleted: it may carry roles other than the review role, and it is not ours
     * to delete. Deleting the review role drops its `integration_role` assignments.
     */
    public function removeAgentAclRolesAndIntegrations(UninstallContext $uninstallContext): void
    {
        if (!$this->connection->createSchemaManager()->tablesExist(['pickware_ai_agent'])) {
            return;
        }

        (new LinkPickwareAgentToSharedIdentitiesInstallationStep($this->connection))->execute();
        $uninstallContext->getContext()->scope(Context::SYSTEM_SCOPE, function(Context $context): void {
            /** @var list<array{integrationId: string|null, aclRoleId: string|null}> $agentIdentities */
            $agentIdentities = $this->connection->fetchAllAssociative(
                <<<'SQL'
                    SELECT
                        IF(`integration_id` = :sharedIntegrationId, NULL, LOWER(HEX(`integration_id`))) AS `integrationId`,
                        LOWER(HEX(`acl_role_id`)) AS `aclRoleId`
                    FROM `pickware_ai_agent`
                    SQL,
                ['sharedIntegrationId' => AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN],
            );
            $removeAgentAclRolesAndIntegrations = function() use ($agentIdentities, $context): void {
                $this->entityManager->delete(
                    IntegrationDefinition::class,
                    array_values(array_filter(array_column($agentIdentities, 'integrationId'))),
                    $context,
                );
                $this->entityManager->delete(
                    AclRoleDefinition::class,
                    array_values(array_filter(array_column($agentIdentities, 'aclRoleId'))),
                    $context,
                );
            };
            // The restrictor is missing when the container was built without this bundle.
            if ($this->container->has(PickwareAiAgentAclRoleWriteRestrictorSubscriber::class)) {
                /** @var PickwareAiAgentAclRoleWriteRestrictorSubscriber $writeRestrictor */
                $writeRestrictor = $this->container->get(PickwareAiAgentAclRoleWriteRestrictorSubscriber::class);
                $writeRestrictor->runWithAgentIdentityRemovalAllowed($removeAgentAclRolesAndIntegrations);
            } else {
                $removeAgentAclRolesAndIntegrations();
            }
        });
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        $uninstallContext->getContext()->scope(Context::SYSTEM_SCOPE, function(Context $context): void {
            $this->stateMachineInstaller->removeStateMachine(new InboxMessageStateMachine(), $context);
            $this->numberRangeInstaller->removeNumberRange(new InboxMessageNumberRange(), $context);

            // The bundle's own bookkeeping goes with the role it describes. Its `config` domain stays: the agent
            // runtime tenant it identifies outlives an uninstall.
            $this->systemConfigUninstaller->uninstallConfigDomain(
                PickwareAiAgentAclRoleEntityPrivilegeReconciler::INTERNAL_SYSTEM_CONFIG_DOMAIN,
            );
        });
    }
}
