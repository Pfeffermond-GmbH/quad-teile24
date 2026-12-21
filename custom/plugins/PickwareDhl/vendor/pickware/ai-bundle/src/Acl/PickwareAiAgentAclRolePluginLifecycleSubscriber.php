<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Acl;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Plugin\Event\PluginPostActivateEvent;
use Shopware\Core\Framework\Plugin\Event\PluginPostUpdateEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Throwable;

class PickwareAiAgentAclRolePluginLifecycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly PickwareAiAgentAclRoleEntityPrivilegeReconciler $reconciler,
        private readonly LoggerInterface $logger,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PluginPostActivateEvent::class => 'reconcile',
            PluginPostUpdateEvent::class => 'reconcile',
        ];
    }

    public function reconcile(PluginPostActivateEvent|PluginPostUpdateEvent $event): void
    {
        try {
            $this->reconciler->reconcile($event->getContext()->getContext());
        } catch (Throwable $exception) {
            $this->logger->error(
                'Reconciling entity read privileges of the Pickware AI agent ACL role failed.',
                ['exception' => $exception],
            );
        }
    }
}
