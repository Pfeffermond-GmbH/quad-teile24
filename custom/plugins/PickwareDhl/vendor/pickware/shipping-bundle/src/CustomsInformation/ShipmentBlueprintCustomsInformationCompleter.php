<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation;

use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStore;
use Pickware\ShippingBundle\Config\Config;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;

// Applied to the blueprint rather than read by each carrier, because carriers of an older release only read the blueprint.
class ShipmentBlueprintCustomsInformationCompleter
{
    public function __construct(
        private readonly CarrierConfigurationStore $carrierConfigurationStore,
        private readonly ConfigService $configService,
    ) {}

    public function completeForCarrier(ShipmentBlueprint $shipmentBlueprint, Config $carrierConfig, ?string $salesChannelId): void
    {
        $commonCustomsInformation = new ShipmentBlueprint();
        $this->configService
            ->getCommonShippingConfigForSalesChannel($salesChannelId)
            ->assignCustomsInformationToShipmentBlueprint($commonCustomsInformation);

        $carrierTechnicalName = $shipmentBlueprint->getCarrierTechnicalName();
        $configuredFieldNames = $carrierTechnicalName === null ? [] : $this->carrierConfigurationStore
            ->findConfigurationDescription($carrierTechnicalName)
            ?->getFieldNames() ?? [];
        foreach (CarrierCustomsInformationField::cases() as $field) {
            // A value the caller set itself, instead of the one taken from the common shipping config, stays as it is.
            $isValueOfCommonShippingConfig = $field->getValueOfShipmentBlueprint($shipmentBlueprint) === $field->getValueOfShipmentBlueprint($commonCustomsInformation);
            if (in_array($field->value, $configuredFieldNames, true) && $isValueOfCommonShippingConfig) {
                $field->assignToShipmentBlueprint($carrierConfig, $shipmentBlueprint);
            }
        }
    }
}
