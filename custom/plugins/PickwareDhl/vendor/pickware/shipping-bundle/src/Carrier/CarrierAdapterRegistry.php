<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Exception;
use LogicException;
use OutOfBoundsException;
use Pickware\DocumentBundle\Document\PageFormat;
use Pickware\FeatureFlagBundle\FeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\FeatureFlagBundle\FeatureFlagType;
use Pickware\ShippingBundle\Carrier\Capabilities\AddressVerificationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CancellationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CarrierConfigurationActionsCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\EndOfDayReportCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ReturnShipmentCancellationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ReturnShipmentsRegistrationCapability;

class CarrierAdapterRegistry implements CarrierAdapterRegistryInterface
{
    public const CONTAINER_TAG = 'pickware_shipping.carrier_adapter';

    /**
     * @var CarrierAdapterRegistration[]
     */
    private array $carrierAdapterRegistrations = [];

    /**
     * @var AbstractCarrierAdapter[]|null
     */
    private ?array $carrierAdapters = null;

    public function __construct(private readonly FeatureFlagService $featureFlagService) {}

    /**
     * @deprecated Remove with v4.0.0. Use `addCarrierAdapterWithFeatureFlags` instead.
     */
    public function addCarrierAdapter(string $technicalName, AbstractCarrierAdapter $carrierAdapter): void
    {
        $this->addCarrierAdapterWithFeatureFlags($technicalName, [], $carrierAdapter);
    }

    /**
     * @param list<string> $featureFlagNames
     * @param string|null $upsellNudgingFeatureFlagName The production feature flag that lets the carrier configuration
     *     offer the carrier to shops whose plan does not include it yet. Without one, the carrier is always offered.
     * @deprecated Rename to `addCarrierAdapter` with v4.0.0
     */
    public function addCarrierAdapterWithFeatureFlags(
        string $technicalName,
        array $featureFlagNames,
        AbstractCarrierAdapter $carrierAdapter,
        ?string $upsellNudgingFeatureFlagName = null,
    ): void {
        // The feature flags MUST NOT be evaluated here: Carrier adapter registrations happen via compiler pass in the
        // container method calls while this service is being constructed. Evaluating a feature flag can trigger the
        // very first feature flag subscriber wave (PickwareFeatureFlagsFilterEvent dispatch). But, because of
        // backwards compatibility (see InstalledCarrierAdapterFeatureFlagActivationSubscriber), a feature flag
        // subscriber may depend on this carrier adapter registry -> a circular service construction -> freeze.
        // To address this, the feature flags are evaluated lazily in ensureCarrierAdaptersInitialized() on first
        // adapter access, e.g. after all compiler pass executions and carrier adapter registrations are completed.
        $this->carrierAdapterRegistrations[] = new CarrierAdapterRegistration(
            technicalName: $technicalName,
            featureFlagNames: $featureFlagNames,
            carrierAdapter: $carrierAdapter,
            upsellNudgingFeatureFlagName: $upsellNudgingFeatureFlagName,
        );
        $this->carrierAdapters = null;
    }

    /**
     * Returns whether at least one carrier adapter is registered, regardless of whether its feature flags are active.
     * Must only be called after all compiler passes have run and the carrier adapter registrations are completed,
     * e.g. from an event subscriber.
     *
     * @deprecated Remove with v4.0.0 together with the InstalledCarrierAdapterFeatureFlagActivationSubscriber, which
     *     is the only intended caller.
     */
    public function hasAnyRegisteredCarrierAdapter(): bool
    {
        return count($this->carrierAdapterRegistrations) > 0;
    }

    /**
     * Must only be called after all compiler passes have run and the carrier adapter registrations are completed,
     * e.g. from an event subscriber.
     */
    private function ensureCarrierAdaptersInitialized(): void
    {
        if ($this->carrierAdapters !== null) {
            return;
        }

        $this->carrierAdapters = [];
        foreach ($this->carrierAdapterRegistrations as $registration) {
            foreach ($registration->featureFlagNames as $featureFlagName) {
                if (!$this->featureFlagService->isActive($featureFlagName)) {
                    continue 2;
                }
            }
            $this->carrierAdapters[$registration->technicalName] = $registration->carrierAdapter;
        }
    }

    public function hasCarrierAdapter(string $technicalName): bool
    {
        $this->ensureCarrierAdaptersInitialized();

        return array_key_exists($technicalName, $this->carrierAdapters);
    }

    /**
     * Returns the production feature flag that keeps the registered adapter of the carrier inactive and that a plan
     * can activate, or null if the carrier has an active adapter, has none registered, is held back by another flag or
     * its upsell nudging feature flag is inactive.
     *
     * Must only be called after all compiler passes have run and the carrier adapter registrations are completed,
     * e.g. from an event subscriber.
     */
    public function findPlanFeatureFlagNameOfInactiveCarrier(string $technicalName): ?string
    {
        if ($this->hasCarrierAdapter($technicalName)) {
            return null;
        }

        $featureFlags = $this->featureFlagService->getFeatureFlags();
        foreach ($this->carrierAdapterRegistrations as $registration) {
            if ($registration->technicalName !== $technicalName) {
                continue;
            }
            if (
                $registration->upsellNudgingFeatureFlagName !== null
                && !$featureFlags->getByName($registration->upsellNudgingFeatureFlagName)?->isActive()
            ) {
                continue;
            }
            $inactiveFeatureFlags = array_values(array_filter(
                array_map($featureFlags->getByName(...), $registration->featureFlagNames),
                fn(?FeatureFlag $featureFlag) => !$featureFlag?->isActive(),
            ));
            if (
                count($inactiveFeatureFlags) === 1
                && $inactiveFeatureFlags[0]?->getType() === FeatureFlagType::Production
            ) {
                return $inactiveFeatureFlags[0]->getName();
            }
        }

        return null;
    }

    /**
     * @return list<PageFormat>
     */
    public function getCarrierPageFormats(): array
    {
        $this->ensureCarrierAdaptersInitialized();

        return $this->getPageFormatsOfCarriers(array_map(strval(...), array_keys($this->carrierAdapters)));
    }

    /**
     * @param string[] $carrierTechnicalNames carriers without a registered adapter are skipped
     * @return list<PageFormat>
     */
    public function getPageFormatsOfCarriers(array $carrierTechnicalNames): array
    {
        $this->ensureCarrierAdaptersInitialized();

        $carrierPageFormats = [];
        foreach ($this->carrierAdapters as $technicalName => $carrierAdapter) {
            if (in_array($technicalName, $carrierTechnicalNames, true) && $carrierAdapter instanceof PageFormatProviding) {
                $pageFormats = $carrierAdapter->getPageFormats();
                if (count(array_filter($pageFormats, fn(PageFormat $pageFormat) => $pageFormat->getId() === null)) > 0) {
                    throw new LogicException(sprintf('Carrier "%s" has a pageformat without a configured id', $technicalName));
                }
                $carrierPageFormats[] = $pageFormats;
            }
        }

        return array_values(array_merge(...$carrierPageFormats));
    }

    public function getCarrierAdapterByTechnicalName(string $technicalName): AbstractCarrierAdapter
    {
        if (!$this->hasCarrierAdapter($technicalName)) {
            throw new OutOfBoundsException(sprintf(
                'CarrierAdapter for Carrier with technical name "%s" is not active.',
                $technicalName,
            ));
        }

        return $this->carrierAdapters[$technicalName];
    }

    public function getCancellationCapability(string $carrierTechnicalName): CancellationCapability
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);
        if (!$carrierAdapter instanceof CancellationCapability) {
            throw new Exception(sprintf('Carrier "%s" is not capable of cancellations.', $carrierTechnicalName));
        }

        return $carrierAdapter;
    }

    public function getReturnShipmentsCapability(string $carrierTechnicalName): ReturnShipmentsRegistrationCapability
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);
        if (!$carrierAdapter instanceof ReturnShipmentsRegistrationCapability) {
            throw new Exception(sprintf('Carrier "%s" is not capable of return label registration.', $carrierTechnicalName));
        }

        return $carrierAdapter;
    }

    public function hasReturnShipmentCapability(string $carrierTechnicalName): bool
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);

        return $carrierAdapter instanceof ReturnShipmentsRegistrationCapability;
    }

    public function getReturnShipmentCancellationCapability(string $carrierTechnicalName): ReturnShipmentCancellationCapability
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);
        if (!$carrierAdapter instanceof ReturnShipmentCancellationCapability) {
            throw new Exception(sprintf('Carrier "%s" is not capable of return cancellations.', $carrierTechnicalName));
        }

        return $carrierAdapter;
    }

    public function hasEndOfDayReportCapability(string $carrierTechnicalName): bool
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);

        return $carrierAdapter instanceof EndOfDayReportCapability;
    }

    public function getEndOfDayReportCapability(string $carrierTechnicalName): EndOfDayReportCapability
    {
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);
        if (!$carrierAdapter instanceof EndOfDayReportCapability) {
            throw new Exception(sprintf('Carrier "%s" is not capable of generating end-of-day reports.', $carrierTechnicalName));
        }

        return $carrierAdapter;
    }

    public function findCredentialsValidationCapability(string $carrierTechnicalName): ?CredentialsValidationCapability
    {
        if (!$this->hasCarrierAdapter($carrierTechnicalName)) {
            return null;
        }
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);

        return $carrierAdapter instanceof CredentialsValidationCapability ? $carrierAdapter : null;
    }

    public function findAddressVerificationCapability(string $carrierTechnicalName): ?AddressVerificationCapability
    {
        if (!$this->hasCarrierAdapter($carrierTechnicalName)) {
            return null;
        }
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);

        return $carrierAdapter instanceof AddressVerificationCapability ? $carrierAdapter : null;
    }

    public function findCarrierConfigurationActionsCapability(string $carrierTechnicalName): ?CarrierConfigurationActionsCapability
    {
        if (!$this->hasCarrierAdapter($carrierTechnicalName)) {
            return null;
        }
        $carrierAdapter = $this->getCarrierAdapterByTechnicalName($carrierTechnicalName);

        return $carrierAdapter instanceof CarrierConfigurationActionsCapability ? $carrierAdapter : null;
    }
}
