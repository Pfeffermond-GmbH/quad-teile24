<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent\Message;

use DateTimeImmutable;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeClient;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeEvent;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeUnavailableException;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningGate;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AsMessageHandler(handles: PublishAgentEventMessage::class)]
class PublishAgentEventMessageHandler
{
    // An event the agent could not take for a day has lost its point, so it falls back to the default retries.
    private const MAXIMUM_DEFERRED_EVENT_AGE = '+1 day';

    public function __construct(
        private readonly AgentRuntimeClient $agentRuntimeClient,
        private readonly FeatureFlagService $featureFlagService,
        private readonly AgentRuntimeTenantProvisioningGate $tenantProvisioningGate,
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function __invoke(PublishAgentEventMessage $message): void
    {
        // Checked again at delivery time: the queue outlives a flag toggle, and an event enqueued while the feature was active must not be published after it was switched off.
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return;
        }

        try {
            $this->agentRuntimeClient->publishEvent($message->getAgentId(), new AgentRuntimeEvent(
                eventType: $message->getEventType(),
                eventId: $message->getEventId(),
                occurredAt: $message->getOccurredAt(),
                payload: $message->getPayload(),
            ));
        } catch (AgentRuntimeUnavailableException $e) {
            if ($e->isIdentityRejection()) {
                // Events are the only thing a shop with no agent edits ever sends, so without this a
                // tenant that went away on the platform would stop the shop's events for good.
                $this->tenantProvisioningGate->forgetProvisionedTenant();
            }

            // Retried only while the runtime might still accept it: a refused event would otherwise burn its whole retry budget before dead-lettering.
            if ($e->isRejection()) {
                throw new UnrecoverableMessageHandlingException($e->getMessage(), 0, $e);
            }

            // The default retries give up within seconds, while an agent with a full backlog needs minutes to take another event.
            $retryAfterInSeconds = $e->getRetryAfterInSeconds();
            if ($retryAfterInSeconds !== null && $message->getOccurredAt()->modify(self::MAXIMUM_DEFERRED_EVENT_AGE) > new DateTimeImmutable()) {
                $this->messageBus->dispatch($message, [new DelayStamp($retryAfterInSeconds * 1000)]);

                return;
            }

            throw $e;
        }
    }
}
