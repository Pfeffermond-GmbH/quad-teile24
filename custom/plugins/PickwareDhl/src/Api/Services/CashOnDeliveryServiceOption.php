<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api\Services;

use Pickware\PickwareDhl\Api\DhlBankTransferData;

class CashOnDeliveryServiceOption extends AbstractShipmentOrderOption
{
    public function __construct(
        private readonly DhlBankTransferData $bankTransferData,
        private readonly float $amountInEuro,
    ) {}

    /**
     * @param array<string, mixed> $shipmentOrderArray
     */
    public function applyToShipmentArray(array &$shipmentOrderArray): void
    {
        if (!isset($shipmentOrderArray['services'])) {
            $shipmentOrderArray['services'] = [];
        }
        $shipmentOrderArray['services']['cashOnDelivery'] = [
            'amount' => [
                'currency' => 'EUR',
                'value' => round($this->amountInEuro, 2),
            ],
        ];

        $shipmentOrderArray['services']['cashOnDelivery'] = array_merge(
            $shipmentOrderArray['services']['cashOnDelivery'],
            $this->bankTransferData->getAsArrayForShipmentDetails(
                $shipmentOrderArray['refNo'] ?? '',
            ),
        );
    }
}
