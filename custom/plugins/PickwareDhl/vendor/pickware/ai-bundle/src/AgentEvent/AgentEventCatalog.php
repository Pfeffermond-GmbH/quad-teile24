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

use Pickware\WebhookTopicBundle\WebhookTopicCatalog;
use Pickware\WebhookTopicBundle\WebhookTopicDescriptor;

/**
 * The events an agent can subscribe to: every webhook topic the installed bundles contribute.
 */
class AgentEventCatalog
{
    // A shop without the webhook topic bundle reports no topic, and an agent then runs on its schedule, by hand or when a flow starts it.
    public function __construct(private readonly ?WebhookTopicCatalog $topicCatalog = null) {}

    /**
     * @return list<SubscribableAgentEvent>
     */
    public function subscribableEvents(): array
    {
        $topics = $this->topicCatalog === null ? [] : array_values($this->topicCatalog->all());
        usort($topics, static fn(WebhookTopicDescriptor $one, WebhookTopicDescriptor $other): int => strcmp($one->name, $other->name));

        return array_map(
            static fn(WebhookTopicDescriptor $descriptor): SubscribableAgentEvent => new SubscribableAgentEvent(
                $descriptor->name,
                $descriptor->description,
            ),
            $topics,
        );
    }

    /**
     * @return list<string>
     */
    public function subscribableEventTypes(): array
    {
        return array_map(
            static fn(SubscribableAgentEvent $event): string => $event->eventType,
            $this->subscribableEvents(),
        );
    }

    public function isSubscribable(string $eventType): bool
    {
        return $this->topicCatalog?->get($eventType) !== null;
    }
}
