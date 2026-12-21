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

use Pickware\PickwareDhl\Adapter\DhlAdapterException;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;

class PreferredNeighbourServiceOption extends AbstractShipmentOrderOption
{
    private const MAX_LENGTH = 100;

    private string $preferredNeighbour;

    public function __construct(string $preferredNeighbour)
    {
        if (mb_strlen($preferredNeighbour) > self::MAX_LENGTH) {
            throw DhlAdapterException::serviceValueTooLong(
                new TranslatedText(german: 'Wunschnachbar', english: 'Preferred neighbour'),
                self::MAX_LENGTH,
                mb_strlen($preferredNeighbour),
            );
        }

        $this->preferredNeighbour = $preferredNeighbour;
    }

    /**
     * @param array<string, mixed> $shipmentOrderArray
     */
    public function applyToShipmentArray(array &$shipmentOrderArray): void
    {
        if (!isset($shipmentOrderArray['services'])) {
            $shipmentOrderArray['services'] = [];
        }
        $shipmentOrderArray['services']['preferredNeighbour'] = $this->preferredNeighbour;
    }
}
