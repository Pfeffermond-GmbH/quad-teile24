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

class EndOfDayReportResult
{
    /**
     * @param list<string>|null $confirmedShipmentNumbers null when the carrier does not report which shipments it closed
     * @param list<string> $errors
     * @param list<EndOfDayReportPdf> $pdfs
     */
    public function __construct(
        public readonly ?array $confirmedShipmentNumbers,
        public readonly array $errors,
        public readonly array $pdfs,
    ) {}

    public function hasFailures(): bool
    {
        return $this->errors !== [];
    }

    public function hasConfirmedShipments(): bool
    {
        if ($this->confirmedShipmentNumbers === null) {
            return $this->pdfs !== [];
        }

        return $this->confirmedShipmentNumbers !== [];
    }

    public function isEmpty(): bool
    {
        return !$this->hasConfirmedShipments() && !$this->hasFailures();
    }
}
