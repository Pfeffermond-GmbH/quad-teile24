<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ReturnTrackingCode;

use Shopware\Core\Checkout\Order\OrderEvents;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderReturnTrackingCodeSynchronizationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly OrderReturnTrackingCodeSynchronizer $orderReturnTrackingCodeSynchronizer,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [OrderEvents::ORDER_WRITTEN_EVENT => 'onOrderWritten'];
    }

    public function onOrderWritten(EntityWrittenEvent $event): void
    {
        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $orderIds = array_values(array_unique(array_map(
            fn(EntityWriteResult $writeResult) => $writeResult->getPrimaryKey(),
            array_filter(
                $event->getWriteResults(),
                fn(EntityWriteResult $writeResult) => array_key_exists('customFields', $writeResult->getPayload()),
            ),
        )));

        $this->orderReturnTrackingCodeSynchronizer->synchronizeReturnTrackingCodesOfOrders($orderIds, $event->getContext());
    }
}
