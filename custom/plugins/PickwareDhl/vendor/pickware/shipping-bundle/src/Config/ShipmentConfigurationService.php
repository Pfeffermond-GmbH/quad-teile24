<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Config;

use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Pickware\ShippingBundle\Shipment\Address;
use Shopware\Core\Framework\Context;

class ShipmentConfigurationService
{
    public function __construct(private readonly ContextResolver $contextResolver) {}

    /**
     * @return array<string, mixed>
     */
    public function getShipmentConfigurationForOrder(
        ShippingMethodConfigEntity $shippingMethodConfig,
        ?string $orderId,
        bool $isReturnShipment,
        Context $context,
        Address $receiverAddress,
        CommonShippingConfig $commonShippingConfig,
    ): array {
        return $this->getShipmentConfigurationForConfigDescription(
            $shippingMethodConfig->getCarrier()->getShipmentConfigOptions(),
            $isReturnShipment ? $shippingMethodConfig->getReturnShipmentConfig() : $shippingMethodConfig->getShipmentConfig(),
            $orderId,
            $receiverAddress,
            $context,
            $commonShippingConfig,
        );
    }

    /**
     * @param array<string, mixed> $configDescription the shipment config options of the carrier
     * @param array<string, mixed> $baseConfig
     * @return array<string, mixed>
     */
    public function getShipmentConfigurationForConfigDescription(
        array $configDescription,
        array $baseConfig,
        ?string $orderId,
        Address $receiverAddress,
        Context $context,
        CommonShippingConfig $commonShippingConfig,
    ): array {
        $resolvedContextDefaults = $this->contextResolver->resolveDefaultConfigContext(
            $configDescription,
            $orderId,
            $context,
            $receiverAddress,
            $commonShippingConfig,
        );

        return [
            ...array_filter($resolvedContextDefaults, fn($value) => $value !== null && $value !== ''),
            ...array_filter(
                $baseConfig,
                // A shipping method config can carry an unresolved placeholder that it copied from the carrier defaults
                fn($value) => $value !== null && $value !== '' && !(is_string($value) && str_starts_with($value, '$context.')),
            ),
        ];
    }
}
