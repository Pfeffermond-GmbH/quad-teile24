<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Shopware\Core\Framework\Routing\KernelListenerPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class AttributionRequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly AttributionResolver $attributionResolver,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => [
                'onKernelController',
                // The earliest point at which the request's context, which the actor is read from, exists; the controller, and with it every write, runs only later.
                KernelListenerPriorities::KERNEL_CONTROLLER_EVENT_CONTEXT_RESOLVE_POST,
            ],
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        $this->attributionResolver->attachToRequestContext($event->getRequest());
    }
}
