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

/**
 * Go Green Plus - für klimaneutrale Versendungen
 */
class GoGreenPlusServiceOption extends AbstractShipmentOrderOption
{
    /**
     * @param array<string, mixed> $shipmentOrderArray
     */
    public function applyToShipmentArray(array &$shipmentOrderArray): void
    {
        if (!isset($shipmentOrderArray['services'])) {
            $shipmentOrderArray['services'] = [];
        }

        $shipmentOrderArray['services']['goGreenPlus'] = true;

        // If dhlRetoure exists (indicating EnclosedReturnLabelOption is present),
        // also set goGreenPlus for the return label
        if (isset($shipmentOrderArray['services']['dhlRetoure'])) {
            $shipmentOrderArray['services']['dhlRetoure']['goGreenPlus'] = true;
        }
    }
}
