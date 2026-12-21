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

class CostCenterOption extends AbstractShipmentOrderOption
{
    private const MAX_LENGTH = 50;

    public function __construct(private readonly string $costCenter) {}

    /**
     * @param array<string, mixed> $shipmentOrderArray
     */
    public function applyToShipmentArray(array &$shipmentOrderArray): void
    {
        $shipmentOrderArray['costCenter'] = mb_substr($this->costCenter, 0, self::MAX_LENGTH);
    }
}
