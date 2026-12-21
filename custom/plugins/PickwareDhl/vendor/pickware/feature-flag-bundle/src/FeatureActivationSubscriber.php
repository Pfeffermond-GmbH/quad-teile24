<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle;

use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FeatureActivationSubscriber implements EventSubscriberInterface
{
    /**
     * @param iterable<FeatureActivationProvider> $featureActivationProviders
     * @param iterable<AbstractFeature> $features
     */
    public function __construct(
        #[TaggedIterator('pickware_feature_flag.feature_activation_provider')]
        private readonly iterable $featureActivationProviders,
        #[TaggedIterator('pickware_feature_flag.feature')]
        private readonly iterable $features,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PickwareFeatureFlagsFilterEvent::class => [
                'activateFeatures',
                PickwareFeatureFlagsFilterEvent::PRIORITY_ON_PREMISES,
            ],
        ];
    }

    public function activateFeatures(PickwareFeatureFlagsFilterEvent $event): void
    {
        $featuresByPackage = [];
        foreach ($this->features as $feature) {
            $featuresByPackage[$feature->getPackage()][$feature->getName()] = $feature;
        }

        foreach ($this->featureActivationProviders as $featureActivationProvider) {
            foreach ($featureActivationProvider->getFeatureActivations() as $featureActivation) {
                $feature = $featuresByPackage[$featureActivation->package][$featureActivation->feature] ?? null;
                if ($feature instanceof ActivatableFeature) {
                    $feature->activate($event->getFeatureFlags());
                } elseif ($featureActivation->fallbackFeatureFlag !== null) {
                    $event->getFeatureFlags()->getByName($featureActivation->fallbackFeatureFlag)?->enable();
                }
            }
        }
    }
}
