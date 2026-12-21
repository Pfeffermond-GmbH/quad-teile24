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

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class FeatureService
{
    /** @var array<string, array<string, AbstractFeature>>|null */
    private ?array $featuresByPackage = null;

    /**
     * @param iterable<AbstractFeature> $registeredFeatures
     */
    public function __construct(
        #[TaggedIterator('pickware_feature_flag.feature')]
        private readonly iterable $registeredFeatures,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    /**
     * Returns null when no installed package registers the feature, e.g. because the owning package is too old.
     */
    public function isActive(string $package, string $feature): ?bool
    {
        return ($this->getFeaturesByPackage()[$package][$feature] ?? null)?->isActive($this->featureFlagService);
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function getFeatureStates(): array
    {
        return array_map(
            fn(array $features) => array_map(
                fn(AbstractFeature $feature) => $feature->isActive($this->featureFlagService),
                $features,
            ),
            $this->getFeaturesByPackage(),
        );
    }

    /**
     * @return array<string, array<string, AbstractFeature>>
     */
    private function getFeaturesByPackage(): array
    {
        if ($this->featuresByPackage !== null) {
            return $this->featuresByPackage;
        }

        $featuresByPackage = [];
        foreach ($this->registeredFeatures as $feature) {
            $alreadyRegisteredFeature = $featuresByPackage[$feature->getPackage()][$feature->getName()] ?? null;
            if ($alreadyRegisteredFeature) {
                throw new LogicException(sprintf(
                    'The feature \'%s\' of package \'%s\' is registered by both \'%s\' and \'%s\'.',
                    $feature->getName(),
                    $feature->getPackage(),
                    $alreadyRegisteredFeature::class,
                    $feature::class,
                ));
            }
            $featuresByPackage[$feature->getPackage()][$feature->getName()] = $feature;
        }

        $this->featuresByPackage = $featuresByPackage;

        return $featuresByPackage;
    }
}
