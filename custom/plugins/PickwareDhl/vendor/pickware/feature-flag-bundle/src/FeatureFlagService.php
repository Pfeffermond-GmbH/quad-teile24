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

use Closure;
use InvalidArgumentException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Cache\ResettableInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;

class FeatureFlagService implements ResettableInterface
{
    private ?FeatureFlagCollection $featureFlags = null;
    private bool $isComputingFeatureFlags = false;

    /** @var list<Closure(): void> */
    private array $callbacksAfterComputation = [];

    /**
     * @param iterable<FeatureFlag>|ServiceLocator<FeatureFlag> $registeredFeatureFlags
     */
    public function __construct(
        #[AutowireLocator('pickware_feature_flag.feature_flag')]
        private readonly iterable|ServiceLocator $registeredFeatureFlags,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function reset(): void
    {
        $this->featureFlags = null;
        $this->isComputingFeatureFlags = false;
        $this->callbacksAfterComputation = [];
    }

    public function getFeatureFlags(): FeatureFlagCollection
    {
        if ($this->featureFlags) {
            return $this->featureFlags;
        }

        $featureFlags = new FeatureFlagCollection();
        $featureFlags->add(...$this->instantiateRegisteredFeatureFlags());
        $this->featureFlags = $featureFlags;

        // Will be removed in version 4.0.0
        $this->eventDispatcher->dispatch(new PickwareFeatureFlagsRegisterEvent($featureFlags));

        $this->isComputingFeatureFlags = true;
        try {
            $this->eventDispatcher->dispatch(new PickwareFeatureFlagsFilterEvent($featureFlags));
        } finally {
            $this->isComputingFeatureFlags = false;
        }

        // A callback may ask to recompute the feature flags, which must not take them away from this lookup.
        $callbacks = $this->callbacksAfterComputation;
        $this->callbacksAfterComputation = [];
        foreach ($callbacks as $callback) {
            $callback();
        }

        return $featureFlags;
    }

    /**
     * Makes the next lookup recompute the feature flags, e.g. because the license lease they are computed from changed.
     * A computation in progress is left alone, because it reads the changed source itself.
     */
    public function recomputeFeatureFlagsOnNextAccess(): void
    {
        if ($this->isComputingFeatureFlags) {
            return;
        }

        $this->featureFlags = null;
    }

    /**
     * Runs the callback once the feature flags are final. While they are being computed (i.e. from within a
     * PickwareFeatureFlagsFilterEvent subscriber), isActive() reflects an intermediate state, so the callback is
     * deferred until the computation is complete.
     *
     * @param Closure(): void $callback
     */
    public function runOnceFeatureFlagsAreComputed(Closure $callback): void
    {
        if ($this->isComputingFeatureFlags) {
            $this->callbacksAfterComputation[] = $callback;

            return;
        }

        $callback();
    }

    public function isActive(string $name): bool
    {
        $featureFlag = $this->getFeatureFlags()->getByName($name);

        return $featureFlag?->isActive() ?? false;
    }

    /**
     * @param list<string> $featureFlagNames
     */
    public function areAllActive(array $featureFlagNames): bool
    {
        if (count($featureFlagNames) === 0) {
            throw new InvalidArgumentException('At least one feature flag name must be passed.');
        }

        foreach ($featureFlagNames as $featureFlagName) {
            if (!$this->isActive($featureFlagName)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return iterable<FeatureFlag>
     */
    private function instantiateRegisteredFeatureFlags(): iterable
    {
        if (!$this->registeredFeatureFlags instanceof ServiceLocator) {
            return $this->registeredFeatureFlags;
        }

        $featureFlags = [];
        foreach ($this->registeredFeatureFlags->getProvidedServices() as $serviceId => $featureFlagClass) {
            // A plugin upload unpacks the release over the running plugin, whose container may list flags it removed.
            if (class_exists($featureFlagClass)) {
                $featureFlags[] = $this->registeredFeatureFlags->get($serviceId);
            }
        }

        return $featureFlags;
    }
}
