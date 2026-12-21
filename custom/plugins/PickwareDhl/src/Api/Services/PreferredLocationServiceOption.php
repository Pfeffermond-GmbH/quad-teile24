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

class PreferredLocationServiceOption extends AbstractShipmentOrderOption
{
    private const MAX_LENGTH = 100;

    private string $preferredLocation;

    public function __construct(string $preferredLocation)
    {
        if (mb_strlen($preferredLocation) > self::MAX_LENGTH) {
            throw DhlAdapterException::serviceValueTooLong(
                new TranslatedText(german: 'Wunschort', english: 'Preferred location'),
                self::MAX_LENGTH,
                mb_strlen($preferredLocation),
            );
        }

        $this->preferredLocation = $preferredLocation;
    }

    /**
     * @param array<string, mixed> $shipmentOrderArray
     */
    public function applyToShipmentArray(array &$shipmentOrderArray): void
    {
        if (!isset($shipmentOrderArray['services'])) {
            $shipmentOrderArray['services'] = [];
        }
        $shipmentOrderArray['services']['preferredLocation'] = $this->preferredLocation;
    }
}
