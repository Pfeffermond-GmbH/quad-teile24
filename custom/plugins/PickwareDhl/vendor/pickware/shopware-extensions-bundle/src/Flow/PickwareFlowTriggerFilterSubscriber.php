<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Flow;

use Psr\EventDispatcher\EventDispatcherInterface;
use Shopware\Core\Framework\Event\BusinessEventCollectorEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PickwareFlowTriggerFilterSubscriber implements EventSubscriberInterface
{
    /**
     * @deprecated Will be removed in the next major version. Released ERP and WMS versions do not allow these themselves.
     */
    private const FLOW_TRIGGERS_OF_RELEASES_WITHOUT_ALLOW_LIST = [
        'pickware_erp.order_shipping.completely_returned',
        'pickware_erp.order_shipping.completely_shipped',
        'pickware_erp.order_shipping.partially_returned',
        'pickware_erp.order_shipping.partially_shipped',
        'pickware_erp.picking.picked',
        'pickware_erp.reorder.reorder_mail',
        'pickware_erp.return.goods_receipt_captured',
    ];

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            BusinessEventCollectorEvent::NAME => [
                'removePickwareFlowTriggersThatAreNotAllowed',
                // Runs after every subscriber that adds flow triggers
                -1000,
            ],
        ];
    }

    public function removePickwareFlowTriggersThatAreNotAllowed(BusinessEventCollectorEvent $event): void
    {
        $allowListEvent = new PickwareFlowTriggerAllowListEvent();
        $allowListEvent->allowFlowTriggers(...self::FLOW_TRIGGERS_OF_RELEASES_WITHOUT_ALLOW_LIST);
        $this->eventDispatcher->dispatch($allowListEvent);
        $allowedFlowTriggerNames = $allowListEvent->getAllowedFlowTriggerNames();

        $flowTriggers = $event->getCollection();
        foreach ($flowTriggers->getElements() as $key => $flowTrigger) {
            if (
                str_contains($flowTrigger->getName(), 'pickware')
                && !in_array($flowTrigger->getName(), $allowedFlowTriggerNames, true)
            ) {
                $flowTriggers->remove($key);
            }
        }
    }
}
