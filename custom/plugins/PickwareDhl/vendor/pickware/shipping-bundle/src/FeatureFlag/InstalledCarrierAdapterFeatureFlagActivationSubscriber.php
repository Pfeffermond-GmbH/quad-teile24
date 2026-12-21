<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\FeatureFlag;

use Pickware\FeatureFlagBundle\PickwareFeatureFlagsFilterEvent;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Activates the shipping bundle feature flag as soon as at least one carrier adapter is present and registered
 * (regardless of license).
 *
 * @deprecated next-major. Remove with v4.0.0. This subscriber activation only exists to be backwards compatible. With
 *     the commit that added this subscriber, the shipping bundle feature flag default was changed from TRUE to FALSE.
 *     All carrier adapters now have a subscriber to activate the feature flag - as we usually do. Without this
 *     additional activation here, this change would be breaking (a NEW ERP Pro would ship a deactivated shipping
 *     bundle and an OLD shipping adapter would not activate it yet). Therefore, this subscriber ensures the old
 *     behavior to activate the shipping bundle feature flag by itself (no carrier adapter subscriber needed). Hence,
 *     this can be removed when all "new" carrier adapters are released.
 */
class InstalledCarrierAdapterFeatureFlagActivationSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly CarrierAdapterRegistry $carrierAdapterRegistry) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PickwareFeatureFlagsFilterEvent::class => [
                'activateShippingBundleFeatureFlag',
                PickwareFeatureFlagsFilterEvent::PRIORITY_ON_PREMISES,
            ],
        ];
    }

    public function activateShippingBundleFeatureFlag(PickwareFeatureFlagsFilterEvent $event): void
    {
        if (!$this->carrierAdapterRegistry->hasAnyRegisteredCarrierAdapter()) {
            return;
        }

        $event->getFeatureFlags()->getByName(ShippingBundleFeatureFlag::NAME)?->enable();
    }
}
