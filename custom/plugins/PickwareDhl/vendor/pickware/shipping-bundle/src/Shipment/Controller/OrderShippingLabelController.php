<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Controller;

use Pickware\ShippingBundle\Shipment\OrderShippingLabelCounter;
use Pickware\ValidationBundle\Annotation\JsonParameterAsArrayOfUuids;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class OrderShippingLabelController
{
    public function __construct(
        private readonly OrderShippingLabelCounter $orderShippingLabelCounter,
    ) {}

    /**
     * @param list<string> $orderIds
     */
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/count-shipping-labels-of-orders',
        name: 'api.action.pickware-shipping.shipment.count-shipping-labels-of-orders',
        defaults: ['_acl' => ['pickware_shipping_shipment:read']],
        methods: ['POST'],
    )]
    public function countShippingLabelsOfOrders(#[JsonParameterAsArrayOfUuids] array $orderIds): Response
    {
        return new JsonResponse([
            'shippingLabelCounts' => (object) $this->orderShippingLabelCounter->countShippingLabelsOfOrders($orderIds),
        ]);
    }
}
