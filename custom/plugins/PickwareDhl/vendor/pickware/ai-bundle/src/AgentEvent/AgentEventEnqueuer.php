<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent;

use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioner;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningPreconditions;
use Pickware\AiBundle\AgentEvent\Message\PublishAgentEventMessage;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Symfony\Component\Messenger\MessageBusInterface;

class AgentEventEnqueuer
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly MessageBusInterface $messageBus,
        private readonly EntityManager $entityManager,
        private readonly AgentRuntimeTenantProvisioner $tenantProvisioner,
        private readonly AgentRuntimeTenantProvisioningPreconditions $preconditions,
        private readonly string $internalAppUrl,
    ) {}

    public function enqueue(AgentEvent $agentEvent): void
    {
        $this->enqueueAll([$agentEvent]);
    }

    /**
     * The events of one moment, which an occurrence naming many subjects reports one of per subject.
     *
     * @param list<AgentEvent> $agentEvents
     */
    public function enqueueAll(array $agentEvents): void
    {
        if ($agentEvents === [] || !$this->canPublish()) {
            return;
        }

        $agents = $this->findActiveAgents();
        foreach ($agentEvents as $agentEvent) {
            // Delivered once per subscriber, because every delivery starts a run in the runtime.
            foreach ($this->findSubscriberIds($agents, $agentEvent->getEventType()) as $agentId) {
                $this->messageBus->dispatch(PublishAgentEventMessage::fromAgentEvent($agentEvent, $agentId));
            }
        }
    }

    /**
     * Delivers an event to one agent, without asking whether it subscribed to the event type.
     *
     * An addressed event is the answer to something that agent itself put in front of the operator,
     * so a subscription would only let it miss its own answer.
     *
     * @return bool Whether it was dispatched, which a caller that must not record an undelivered event asks for
     */
    public function enqueueForAgent(AgentEvent $agentEvent, string $agentId): bool
    {
        if (!$this->canPublish()) {
            return false;
        }

        $this->messageBus->dispatch(PublishAgentEventMessage::fromAgentEvent($agentEvent, $agentId));

        return true;
    }

    /**
     * Whether this shop can publish an event at all, which a caller that must not silently swallow one asks first.
     */
    public function canPublish(): bool
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return false;
        }

        $internalAppUrl = trim($this->internalAppUrl);
        if ($internalAppUrl === '') {
            return false;
        }

        // Only a shop that published a configuration has a runtime to address; anything published
        // earlier could only dead-letter. Whether that runtime is currently serving is deliberately
        // not asked here — this runs inside order placement, and the event itself is delivered by a
        // worker that can find out without a merchant waiting for the answer.
        $provisionableShopUrl = $this->preconditions->resolveOwnShopUrl();
        if ($provisionableShopUrl === null || !$this->tenantProvisioner->hasReachableRuntime($provisionableShopUrl)) {
            return false;
        }

        $internalAppUrlScheme = parse_url($internalAppUrl, PHP_URL_SCHEME);

        return filter_var($internalAppUrl, FILTER_VALIDATE_URL) !== false
            && in_array($internalAppUrlScheme, ['http', 'https'], true);
    }

    /**
     * @return EntityCollection<AgentEntity>
     */
    private function findActiveAgents(): EntityCollection
    {
        // Read in the system context: which agents exist is not scoped to whoever triggered the event.
        return $this->entityManager->findBy(
            AgentDefinition::class,
            ['active' => true],
            Context::createDefaultContext(),
        );
    }

    /**
     * @param EntityCollection<AgentEntity> $agents
     *
     * @return list<string>
     */
    private function findSubscriberIds(EntityCollection $agents, string $eventType): array
    {
        $subscribers = $agents->filter(
            static fn(AgentEntity $agent): bool => in_array($eventType, $agent->getEventTypes(), true),
        );

        return array_values($subscribers->getIds());
    }
}
