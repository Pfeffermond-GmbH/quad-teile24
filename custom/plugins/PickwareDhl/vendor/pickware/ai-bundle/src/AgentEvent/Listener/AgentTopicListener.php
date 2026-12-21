<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent\Listener;

use DateTimeImmutable;
use Pickware\AiBundle\AgentEvent\AgentEvent;
use Pickware\AiBundle\AgentEvent\AgentEventEnqueuer;
use Pickware\AiBundle\AgentEvent\DependencyInjection\AgentTopicListenerCompilerPass;
use Pickware\WebhookTopicBundle\EventBoundWebhookTopic;
use Pickware\WebhookTopicBundle\WebhookTopicCatalog;
use Pickware\WebhookTopicBundle\WebhookTopicDescriptor;
use Pickware\WebhookTopicBundle\WebhookTopicOccurrence;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Registered by {@see AgentTopicListenerCompilerPass} for the union of every domain-event topic's event, so an agent
 * runs on the same moments a webhook subscriber is notified of.
 */
class AgentTopicListener
{
    public function __construct(
        private readonly AgentEventEnqueuer $agentEventEnqueuer,
        // Null only in a shop without the webhook topic bundle, where the compiler pass subscribes this listener to nothing.
        private readonly ?WebhookTopicCatalog $topicCatalog = null,
    ) {}

    public function onDomainEvent(object $event, string $eventName): void
    {
        if ($this->topicCatalog === null) {
            return;
        }

        $occurredAt = new DateTimeImmutable();
        foreach ($this->topicCatalog->descriptorsForEvent($eventName) as $descriptor) {
            /** @var EventBoundWebhookTopic $topic */
            $topic = $this->topicCatalog->topic($descriptor->name);
            $this->enqueue($descriptor, $topic->extractSubjectIds($event), $occurredAt);
        }
    }

    public function onTopicOccurrence(WebhookTopicOccurrence $occurrence): void
    {
        if ($this->topicCatalog === null) {
            return;
        }

        $this->enqueue(
            $this->topicCatalog->descriptorForTopicClass($occurrence->topicClass),
            $occurrence->subjectIds,
            new DateTimeImmutable(),
        );
    }

    /**
     * @param list<string> $subjectIds
     */
    private function enqueue(WebhookTopicDescriptor $descriptor, array $subjectIds, DateTimeImmutable $occurredAt): void
    {
        $this->agentEventEnqueuer->enqueueAll(array_map(
            fn(string $subjectId): AgentEvent => new AgentEvent(
                eventType: $descriptor->name,
                eventId: Uuid::randomHex(),
                occurredAt: $occurredAt,
                // The internal id, not the global one a webhook carries: a run addresses the subject through the shop's own MCP tools.
                payload: [
                    'subjectType' => $descriptor->subjectTypeName,
                    'subjectId' => $subjectId,
                ],
            ),
            array_values(array_unique($subjectIds)),
        ));
    }
}
