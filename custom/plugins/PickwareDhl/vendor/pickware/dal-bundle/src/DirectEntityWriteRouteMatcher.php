<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Shopware\Core\Checkout\Order\Api\OrderActionController;
use Shopware\Core\Framework\Api\Controller\ApiController;
use Shopware\Core\Framework\Api\Controller\SyncController;
use Shopware\Core\System\StateMachine\Api\StateMachineActionController;
use Symfony\Component\HttpFoundation\Request;

/**
 * Answers whether a request writes entities on behalf of the client: through Shopware's generic entity API, or through
 * one of its actions that exists only to let the client drive such a write. Matching on the controller instead of the
 * route name is deliberate: `ApiRouteLoader` names its routes `api.<entity>.update`, but so are unrelated routes like
 * `api.extension.update` and our own `api.action.pickware-shopify-integration.webhook.order.update`.
 */
class DirectEntityWriteRouteMatcher
{
    private const ENTITY_WRITE_CONTROLLERS = [
        ApiController::class . '::create',
        ApiController::class . '::update',
        ApiController::class . '::delete',
        SyncController::class . '::sync',
        // A state machine transition is a write the client asked for, even though it does not go through the generic
        // entity API: the transition it names becomes the entity's new state. Shopware serves the transitions of an
        // order and its deliveries and transactions from their own controller, next to the generic one.
        StateMachineActionController::class . '::transitionState',
        OrderActionController::class . '::orderStateTransition',
        OrderActionController::class . '::orderDeliveryStateTransition',
        OrderActionController::class . '::orderTransactionStateTransition',
    ];

    public function matches(Request $request): bool
    {
        $controller = $request->attributes->get('_controller');

        return is_string($controller) && in_array($controller, self::ENTITY_WRITE_CONTROLLERS, true);
    }
}
