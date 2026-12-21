<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UsageTelemetryContracts;

final class PointOfSaleOrderCountEvent
{
    private int $pointOfSaleOrderCount = 0;

    public function __construct(
        private readonly ReportPeriod $orderDatePeriod,
    ) {}

    public function getOrderDatePeriod(): ReportPeriod
    {
        return $this->orderDatePeriod;
    }

    public function addPointOfSaleOrders(int $pointOfSaleOrderCount): void
    {
        $this->pointOfSaleOrderCount += $pointOfSaleOrderCount;
    }

    public function getPointOfSaleOrderCount(): int
    {
        return $this->pointOfSaleOrderCount;
    }
}
