<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\OrderDelivery\Controller;

use Pickware\HttpUtils\ResponseFactory;
use Pickware\ShopwareExtensionsBundle\OrderDelivery\OrderDeliveryService;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class OrderDeliveryController
{
    public function __construct(private readonly OrderDeliveryService $orderDeliveryService) {}

    /**
     * @param array<mixed> $orderIds
     */
    #[Route(
        path: '/api/_action/pickware-shopware-extensions/orders/primary-delivery-states',
        name: 'api.action.pickware-shopware-extensions.orders.primary-delivery-states',
        methods: ['GET'],
    )]
    public function getPrimaryOrderDeliveryStates(
        Context $context,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[0-9a-f]{32}$/D'])]
        array $orderIds = [],
    ): JsonResponse {
        // The filter of the query parameter also accepts nested arrays of valid ids.
        $validOrderIds = array_values(array_filter($orderIds, is_string(...)));
        if ($validOrderIds === [] || count($validOrderIds) !== count($orderIds)) {
            return ResponseFactory::createParameterMissingResponse('orderIds');
        }

        return new JsonResponse([
            'deliveryStates' => $this->orderDeliveryService->getPrimaryOrderDeliveryStates($validOrderIds, $context),
        ]);
    }
}
