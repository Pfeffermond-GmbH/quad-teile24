<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport;

use DateTimeInterface;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Carrier-agnostic representation of a single shipment row on an end-of-day report.
 *
 * Adapters that want to use the shared report layout in the shipping bundle (rendered via the
 * `EndOfDayReportPdfBuilder` service) map their carrier-specific response into a list of these
 * entries. Adapters whose carrier API returns a fully rendered PDF directly do not need to use
 * this DTO and can return their PDF bytes unchanged in `EndOfDayReportResult::pdfFileContents`.
 */
#[Exclude]
class EndOfDayReportShipmentEntry
{
    /**
     * @param list<string> $parcelNumbers
     * @param array<string, scalar|null> $carrierMetadata Optional additional fields the carrier wants printed on the
     *        report (e.g. service product, weight, sub-references). Rendered as a key/value list under the standard
     *        columns.
     */
    public function __construct(
        public readonly string $shipmentReference,
        public readonly array $parcelNumbers,
        public readonly string $recipientName,
        public readonly string $recipientCity,
        public readonly string $recipientCountry,
        public readonly DateTimeInterface $shippingDate,
        public readonly array $carrierMetadata = [],
    ) {}
}
