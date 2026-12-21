<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Sync;

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Shopware\Core\Framework\Plugin\Event\PluginPostActivateEvent;
use Shopware\Core\Framework\Plugin\Event\PluginPostDeactivateEvent;
use Shopware\Core\Framework\Plugin\Event\PluginPostInstallEvent;
use Shopware\Core\Framework\Plugin\Event\PluginPostUninstallEvent;
use Shopware\Core\Framework\Plugin\Event\PluginPostUpdateEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Sets the global access-scope stale marker after any plugin lifecycle
 * event that can change the registered
 * {@see GraphQLAccessScope} set.
 *
 * The reconciliation itself happens lazily on the next GraphQL request,
 * not here, to keep plugin install/update/activate fast and to avoid
 * pulling Shopware's full DAL bootstrap into the plugin lifecycle path.
 */
final class AccessScopeRegistryStaleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly AccessScopeRegistryStaleMarker $staleMarker,
    ) {}

    /**
     * @return array<class-string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            PluginPostInstallEvent::class => 'markStale',
            PluginPostActivateEvent::class => 'markStale',
            PluginPostUpdateEvent::class => 'markStale',
            PluginPostDeactivateEvent::class => 'markStale',
            PluginPostUninstallEvent::class => 'markStale',
        ];
    }

    public function markStale(): void
    {
        $this->staleMarker->markStale();
    }
}
