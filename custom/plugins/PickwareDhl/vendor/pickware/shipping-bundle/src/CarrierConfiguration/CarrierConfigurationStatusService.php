<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration;

use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;

class CarrierConfigurationStatusService
{
    // Its releases from before the central configuration do not describe it, but never had settings to move here.
    private const ADDRESS_LABEL_CARRIER_TECHNICAL_NAME = 'addressLabel';

    public function __construct(
        private readonly CarrierConfigurationStore $carrierConfigurationStore,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
    ) {}

    /**
     * @return list<CarrierConfigurationStatus> one per installed carrier
     */
    public function getCarrierStatuses(): array
    {
        $allValues = $this->carrierConfigurationStore->getAllValues();

        return array_map(
            fn(string $carrierTechnicalName) => $this->getCarrierStatus($carrierTechnicalName, $allValues[$carrierTechnicalName] ?? []),
            $this->carrierConfigurationStore->getCarrierTechnicalNames(),
        );
    }

    /**
     * @param array<string, array<string, mixed>> $valuesByScope keyed by sales channel id or CarrierConfigurationStatus::DEFAULT_SCOPE
     */
    private function getCarrierStatus(string $carrierTechnicalName, array $valuesByScope): CarrierConfigurationStatus
    {
        if (!$this->carrierAdapterRegistry->hasCarrierAdapter($carrierTechnicalName)) {
            return new CarrierConfigurationStatus($carrierTechnicalName, CarrierConfigurationState::Inactive);
        }
        $configurationDescription = $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName);
        if ($configurationDescription === null && $carrierTechnicalName === self::ADDRESS_LABEL_CARRIER_TECHNICAL_NAME) {
            return new CarrierConfigurationStatus($carrierTechnicalName, CarrierConfigurationState::NeedsNoConfiguration);
        }
        if ($configurationDescription === null) {
            return new CarrierConfigurationStatus($carrierTechnicalName, CarrierConfigurationState::AwaitingUpdate);
        }
        // A carrier that stores values without fields, like Amazon marking itself as added, is configured once it stores one.
        if ($configurationDescription->getValueNames() === []) {
            return new CarrierConfigurationStatus($carrierTechnicalName, CarrierConfigurationState::NeedsNoConfiguration);
        }
        if ($valuesByScope === []) {
            return new CarrierConfigurationStatus($carrierTechnicalName, CarrierConfigurationState::Unconfigured);
        }

        $defaultScopeValues = $configurationDescription->normalizeValues($valuesByScope[CarrierConfigurationStatus::DEFAULT_SCOPE] ?? []);
        $missingFieldNamesByScope = [];
        foreach ($valuesByScope as $scope => $values) {
            $isDefaultScope = $scope === CarrierConfigurationStatus::DEFAULT_SCOPE;
            $missingFieldNamesByScope[$scope] = (new CarrierConfigurationScope(
                $carrierTechnicalName,
                $configurationDescription,
                $isDefaultScope ? $defaultScopeValues : $configurationDescription->normalizeValues($values),
                $isDefaultScope ? null : $defaultScopeValues,
            ))->getMissingFieldNames();
        }
        $hasCompleteScope = in_array([], $missingFieldNamesByScope, true);

        return new CarrierConfigurationStatus(
            carrierTechnicalName: $carrierTechnicalName,
            state: $hasCompleteScope ? CarrierConfigurationState::Complete : CarrierConfigurationState::Incomplete,
            isConfiguredForAllSalesChannels: array_key_exists(CarrierConfigurationStatus::DEFAULT_SCOPE, $valuesByScope),
            salesChannelIdsWithOwnValues: array_values(array_map(
                strval(...),
                array_diff(array_keys($valuesByScope), [CarrierConfigurationStatus::DEFAULT_SCOPE]),
            )),
            missingFieldNamesBySalesChannelId: array_filter($missingFieldNamesByScope, fn(array $fieldNames) => $fieldNames !== []),
        );
    }
}
