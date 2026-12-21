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

use Pickware\ShippingBundle\Carrier\Capabilities\AddressVerificationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CancellationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CarrierConfigurationActionsCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CashOnDeliveryCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\EndOfDayReportCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\MultiTrackingCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\OrderDocumentTransmissionCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ReturnShipmentCancellationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ReturnShipmentsRegistrationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ShipmentsRegistrationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\SupportsOrderLessShipments;

abstract class AbstractCarrierAdapter implements ShipmentsRegistrationCapability
{
    public const CAPABILITY_ADDRESS_VERIFICATION = 'addressVerification';
    public const CAPABILITY_CANCELLATION = 'cancellation';
    public const CAPABILITY_CASH_ON_DELIVERY = 'cashOnDelivery';
    public const CAPABILITY_CONFIGURATION_ACTIONS = 'configurationActions';
    public const CAPABILITY_CREDENTIALS_VALIDATION = 'credentialsValidation';
    public const CAPABILITY_END_OF_DAY_REPORT = 'endOfDayReport';
    public const CAPABILITY_MULTI_TRACKING = 'multiTracking';
    public const CAPABILITY_SHIPMENTS_REGISTRATION = 'shipmentsRegistration';
    public const CAPABILITY_RETURN_SHIPMENTS_REGISTRATION = 'returnShipmentsRegistration';
    public const CAPABILITY_RETURN_LABEL_CANCELLATION = 'returnLabelCancellation';
    public const CAPABILITY_SUPPORTS_ORDER_LESS_SHIPMENTS = 'supportsOrderLessShipments';
    public const CAPABILITY_ORDER_DOCUMENT_TRANSMISSION = 'orderDocumentTransmission';

    /**
     * @var array<string, class-string>
     */
    private const CAPABILITIES = [
        self::CAPABILITY_ADDRESS_VERIFICATION => AddressVerificationCapability::class,
        self::CAPABILITY_CANCELLATION => CancellationCapability::class,
        self::CAPABILITY_CASH_ON_DELIVERY => CashOnDeliveryCapability::class,
        self::CAPABILITY_CONFIGURATION_ACTIONS => CarrierConfigurationActionsCapability::class,
        self::CAPABILITY_CREDENTIALS_VALIDATION => CredentialsValidationCapability::class,
        self::CAPABILITY_END_OF_DAY_REPORT => EndOfDayReportCapability::class,
        self::CAPABILITY_MULTI_TRACKING => MultiTrackingCapability::class,
        self::CAPABILITY_SHIPMENTS_REGISTRATION => ShipmentsRegistrationCapability::class,
        self::CAPABILITY_RETURN_SHIPMENTS_REGISTRATION => ReturnShipmentsRegistrationCapability::class,
        self::CAPABILITY_RETURN_LABEL_CANCELLATION => ReturnShipmentCancellationCapability::class,
        self::CAPABILITY_SUPPORTS_ORDER_LESS_SHIPMENTS => SupportsOrderLessShipments::class,
        self::CAPABILITY_ORDER_DOCUMENT_TRANSMISSION => OrderDocumentTransmissionCapability::class,
    ];

    public function getMaxCustomerReferenceLength(): ?int
    {
        return null;
    }

    /**
     * @return string[]
     */
    public function getCapabilities(): array
    {
        $capabilities = [];

        foreach (self::CAPABILITIES as $capability => $interfaceName) {
            // @phpstan-ignore instanceof.alwaysTrue (Subclasses implement the capability interfaces, this class does not)
            if ($this instanceof $interfaceName) {
                $capabilities[] = $capability;
            }
        }

        return $capabilities;
    }
}
