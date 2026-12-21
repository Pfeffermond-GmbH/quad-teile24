<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The place that belongs to an incoterm on a commercial invoice. It is the destination city for destination
 * incoterms (DAP, DDP, ...) and the office of origin for origin incoterms (EXW, FCA, ...), falling back to
 * the office of origin when the destination city is missing.
 */
#[Exclude]
class IncotermLocation
{
    /**
     * Incoterms whose named place is the destination (the buyer's location). For every other incoterm (EXW,
     * FCA, FAS, FOB, ...) the named place is on the seller's side. DDU, DAT, DEQ, DES and DAF are deprecated
     * but still offered by some carriers, so they are classified here as well.
     */
    private const DESTINATION_INCOTERMS = [
        'CPT',
        'CIP',
        'CFR',
        'CIF',
        'CFI',
        'DAP',
        'DAT',
        'DPU',
        'DDP',
        'DDU',
        'DEQ',
        'DES',
        'DAF',
    ];

    public function __construct(
        private readonly ?string $incoterm,
        private readonly ?string $officeOfOrigin = null,
        private readonly ?string $destinationCity = null,
    ) {}

    public function getValue(): ?string
    {
        if (!in_array($this->incoterm, self::DESTINATION_INCOTERMS, true)) {
            return $this->officeOfOrigin;
        }
        if ($this->destinationCity === null || $this->destinationCity === '') {
            return $this->officeOfOrigin;
        }

        return $this->destinationCity;
    }
}
