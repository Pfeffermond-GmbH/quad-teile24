<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Flow;

use LogicException;
use Pickware\PickwareErpStarter\Flow\Subscriber\EnabledPickwareBusinessEventNameCollectorEvent;
use Pickware\ShopwareExtensionsBundle\Flow\PickwareFlowTriggerAllowListEvent;
use Shopware\Core\Framework\Event\BusinessEventCollector;
use Shopware\Core\Framework\Event\BusinessEventCollectorEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ShippingLabelCreatedBusinessEventCollectorSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly BusinessEventCollector $businessEventCollector) {}

    public static function getSubscribedEvents(): array
    {
        return [
            BusinessEventCollectorEvent::NAME => [
                'addShippingLabelCreatedEvent',
                // Adds the event before any other subscriber to prevent missing awareness or action
                1000,
            ],
            PickwareFlowTriggerAllowListEvent::class => 'allowShippingLabelCreatedEvent',
            // Soft usage: older ERP releases hide every flow trigger that is not enabled through this event
            EnabledPickwareBusinessEventNameCollectorEvent::class => 'enableShippingLabelCreatedEvent',
        ];
    }

    public function allowShippingLabelCreatedEvent(PickwareFlowTriggerAllowListEvent $event): void
    {
        $event->allowFlowTriggers(ShippingLabelCreatedEvent::EVENT_NAME);
    }

    public function enableShippingLabelCreatedEvent(EnabledPickwareBusinessEventNameCollectorEvent $event): void
    {
        $event->addEnabledBusinessEventName(ShippingLabelCreatedEvent::EVENT_NAME);
    }

    public function addShippingLabelCreatedEvent(BusinessEventCollectorEvent $event): void
    {
        $definition = $this->businessEventCollector->define(ShippingLabelCreatedEvent::class);
        if ($definition === null) {
            throw new LogicException(sprintf("'%s' is not a valid business event.", ShippingLabelCreatedEvent::class));
        }
        $event->getCollection()->set($definition->getName(), $definition);
    }
}
