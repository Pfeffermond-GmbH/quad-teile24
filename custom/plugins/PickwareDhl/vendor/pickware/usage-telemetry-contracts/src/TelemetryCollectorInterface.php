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

use Shopware\Core\Framework\Context;

interface TelemetryCollectorInterface
{
    /**
     * An empty list means "does not apply". A snapshot collector ignores the period or reports only the newest one.
     *
     * @return list<TelemetryEvent>
     */
    public function collect(ReportPeriod $period, Context $context): array;
}
