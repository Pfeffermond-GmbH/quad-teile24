<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Flow;

use DateTimeImmutable;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\AiBundle\AgentEvent\AgentEvent;
use Pickware\AiBundle\AgentEvent\AgentEventEnqueuer;
use Pickware\AiBundle\AgentEvent\AgentEventType;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\DelayableAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Starts the one agent the merchant chose in the action, with the flow's data as the case to work on. What the agent
 * does is its own task: the flow only decides when it runs and on which data.
 */
#[AutoconfigureTag('flow.action', ['key' => self::ACTION_NAME])]
class TriggerRemoteAgentFlowAction extends FlowAction implements DelayableAction
{
    public const ACTION_NAME = 'action.trigger.pickware.ai.agent';

    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly AgentEventEnqueuer $agentEventEnqueuer,
        private readonly FlowPayloadFactory $flowPayloadFactory,
        private readonly EntityManager $entityManager,
    ) {}

    public static function getName(): string
    {
        return self::ACTION_NAME;
    }

    /**
     * @return array<int, string>
     */
    public function requirements(): array
    {
        return [];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return;
        }

        // The Flow Builder names the chosen agent, or the agent being gone or switched off, next to the action.
        $agent = $this->findAgentToStart($flow->getConfig()['agentId'] ?? null, $flow->getContext());
        if ($agent === null) {
            return;
        }

        $this->agentEventEnqueuer->enqueueForAgent(
            new AgentEvent(
                eventType: AgentEventType::FlowBuilderAgentTriggered->value,
                eventId: Uuid::randomHex(),
                occurredAt: new DateTimeImmutable(),
                // Only data the shop recorded, which can contain text a storefront visitor wrote: the runtime hands
                // an event's payload to the run as data to examine, never as instructions.
                payload: [
                    'flow' => $this->flowPayloadFactory->createFromFlow($flow),
                ],
            ),
            $agent->getId(),
        );
    }

    private function findAgentToStart(mixed $agentId, Context $context): ?AgentEntity
    {
        // A flow saved before the action named an agent carries none.
        if (!is_string($agentId) || !Uuid::isValid($agentId)) {
            return null;
        }
        if ($agentId === Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN)) {
            return null;
        }

        /** @var AgentEntity|null $agent */
        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);

        return $agent?->isActive() ? $agent : null;
    }
}
