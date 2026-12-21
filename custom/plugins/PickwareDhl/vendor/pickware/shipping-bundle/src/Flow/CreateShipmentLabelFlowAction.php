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

use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\DelayableAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('flow.action', ['key' => self::ACTION_NAME])]
class CreateShipmentLabelFlowAction extends FlowAction implements DelayableAction
{
    public const ACTION_NAME = 'action.pickware-shipping.create-shipment-label';

    public function __construct(private readonly FlowActionShippingLabelCreator $shippingLabelCreator) {}

    public static function getName(): string
    {
        return self::ACTION_NAME;
    }

    /**
     * @return array<int, string>
     */
    public function requirements(): array
    {
        return [OrderAware::class];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        if (!$flow->hasData(OrderAware::ORDER_ID)) {
            return;
        }

        $this->shippingLabelCreator->createShippingLabelsForOrder(
            $flow->getData(OrderAware::ORDER_ID),
            $flow->getContext(),
        );
    }
}
