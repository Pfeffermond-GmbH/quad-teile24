<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\IntegrationBackfill;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\AiBundle\Agent\AgentIntegrationResolver;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Installation\Steps\ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Each waiting agent gets a message of its own, so the message queue retries an agent the runtime does not take and
 * finally keeps it in the failed transport; few agents ever wait. Until no agent but the Pickware agent waits, the
 * waiting agents call with the shared integration and keep what its role grants them, and only then is the shared role
 * converted into the review role. Provisioning an agent is idempotent, so a second start running alongside only
 * repeats work. Every activation starts it again while agents wait, which also retries the agents whose messages ended
 * in the failed transport.
 */
#[Autoconfigure(public: true)]
class AgentIntegrationBackfillService
{
    public function __construct(
        private readonly AgentIntegrationResolver $agentIntegrationResolver,
        private readonly AgentService $agentService,
        private readonly MessageBusInterface $messageBus,
        private readonly FeatureFlagService $featureFlagService,
        private readonly EntityManager $entityManager,
        private readonly SystemConfigService $systemConfigService,
        // Lazy: the factory collects every MCP tool, which only the end of the backfill needs.
        #[Autowire(lazy: true)]
        private readonly PickwareAiAgentAclRoleFactory $aclRoleFactory,
        private readonly Connection $connection,
    ) {}

    public function startBackfill(): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return;
        }

        foreach ($this->agentIntegrationResolver->findAgentIdsWaitingForOwnIntegration() as $agentId) {
            $this->messageBus->dispatch(new AgentIntegrationBackfillMessage($agentId));
        }
    }

    #[AsMessageHandler]
    public function provisionOwnIntegration(AgentIntegrationBackfillMessage $message): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return;
        }

        if ($this->agentIntegrationResolver->isAgentWaitingForOwnIntegration($message->getAgentId())) {
            $this->agentService->provisionOwnIntegration($message->getAgentId(), Context::createDefaultContext());
        }

        (new ConvertSharedAgentAclRoleToReviewAclRoleInstallationStep(
            $this->entityManager,
            $this->systemConfigService,
            $this->aclRoleFactory,
            $this->agentIntegrationResolver,
            $this->connection,
        ))->execute(Context::createDefaultContext());
    }
}
