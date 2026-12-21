<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier\Capabilities;

use DateTimeImmutable;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportException;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportResult;
use Shopware\Core\Framework\Context;

interface EndOfDayReportCapability
{
    /**
     * Requests an end-of-day report for the given date range from the carrier and returns 0-N PDFs for it.
     *
     * The date range is inclusive on both ends: both `$fromDate` and `$toDate` are part of the report, and the time
     * component of both timestamps is ignored. Implementations should treat the range as whole calendar days in the
     * shipper's local timezone. Implementations decide how many PDF documents to return (e.g. one per calendar day
     * or one aggregate PDF) and how to name them.
     *
     * @throws EndOfDayReportException when the merchant has not set up the carrier for end-of-day reports
     */
    public function generateEndOfDayReport(
        DateTimeImmutable $fromDate,
        DateTimeImmutable $toDate,
        Context $context,
    ): EndOfDayReportResult;
}
