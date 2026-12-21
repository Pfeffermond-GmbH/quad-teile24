<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Context;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class AdminApiContextUserExtensionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => [
                'onKernelController',
                -11,
            ],
        ];
    }

    // Sync path: FlowFactory replaces AdminApiSource with SystemSource but copies context extensions; adding OriginalUserIdContextExtension here ensures it is available when flows trigger state transitions synchronously in the same HTTP request.
    public function onKernelController(ControllerEvent $event): void
    {
        $context = ContextExtension::findFromRequest($event->getRequest());
        if ($context === null) {
            return;
        }
        $userId = ContextExtension::findUserId($context);
        if ($userId === null) {
            return;
        }
        $context->addExtension(
            OriginalUserIdContextExtension::EXTENSION_KEY,
            new OriginalUserIdContextExtension($userId),
        );
    }
}
