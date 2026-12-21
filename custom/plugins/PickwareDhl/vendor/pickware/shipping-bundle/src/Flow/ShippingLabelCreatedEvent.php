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

use Shopware\Core\Content\Flow\Dispatching\Aware\ScalarValuesAware;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\EventData\ArrayType;
use Shopware\Core\Framework\Event\EventData\EventDataCollection;
use Shopware\Core\Framework\Event\EventData\ScalarValueType;
use Shopware\Core\Framework\Event\FlowEventAware;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Contracts\EventDispatcher\Event;

class ShippingLabelCreatedEvent extends Event implements OrderAware, FlowEventAware, ScalarValuesAware
{
    public const EVENT_NAME = 'pickware_shipping.shipping_label.created';

    /**
     * @param non-empty-list<string> $shipmentIds
     */
    public function __construct(
        private readonly Context $context,
        private readonly string $orderId,
        private readonly array $shipmentIds,
    ) {}

    public static function getAvailableData(): EventDataCollection
    {
        return (new EventDataCollection())
            ->add('shipmentIds', new ArrayType(new ScalarValueType(ScalarValueType::TYPE_STRING)));
    }

    public function getName(): string
    {
        return self::EVENT_NAME;
    }

    public function getContext(): Context
    {
        return $this->context;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    /**
     * @return non-empty-list<string>
     */
    public function getShipmentIds(): array
    {
        return $this->shipmentIds;
    }

    public function getValues(): array
    {
        return ['shipmentIds' => $this->shipmentIds];
    }
}
