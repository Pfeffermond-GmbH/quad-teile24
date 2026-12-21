<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent\DependencyInjection;

use Pickware\AiBundle\AgentEvent\Listener\AgentTopicListener;
use Pickware\WebhookTopicBundle\WebhookTopicOccurrence;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Subscribes {@see AgentTopicListener} to the events of the compiled topic catalog and to
 * {@see WebhookTopicOccurrence}, so an agent subscribes to the same topics a webhook subscriber does.
 */
final class AgentTopicListenerCompilerPass implements CompilerPassInterface
{
    // Spelled out rather than read from `WebhookTopicCatalogCompilerPass`, whose bundle a shop with only Pickware AI installed does not have.
    public const COMPILED_TOPICS_PARAMETER = 'pickware_webhook.compiled_topics';

    public function process(ContainerBuilder $container): void
    {
        // A shop without the webhook topic bundle reports no topic, so the listener stays subscribed to nothing.
        if (!$container->hasParameter(self::COMPILED_TOPICS_PARAMETER)) {
            return;
        }

        /** @var list<array{eventName: string|null}> $compiledTopics */
        $compiledTopics = $container->getParameter(self::COMPILED_TOPICS_PARAMETER);

        $eventNames = [];
        $hasDispatchedTopic = false;
        foreach ($compiledTopics as $compiledTopic) {
            if ($compiledTopic['eventName'] === null) {
                $hasDispatchedTopic = true;
            } else {
                $eventNames[$compiledTopic['eventName']] = true;
            }
        }

        $listener = $container->findDefinition(AgentTopicListener::class);
        foreach (array_keys($eventNames) as $eventName) {
            $listener->addTag('kernel.event_listener', [
                'event' => $eventName,
                'method' => 'onDomainEvent',
            ]);
        }
        if ($hasDispatchedTopic) {
            $listener->addTag('kernel.event_listener', [
                'event' => WebhookTopicOccurrence::class,
                'method' => 'onTopicOccurrence',
            ]);
        }
    }
}
