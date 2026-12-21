<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\OrderDocumentTransmission;

use Pickware\InstallationLibrary\DocumentType\DocumentType;

class CommercialInvoiceOrderDocumentType extends DocumentType
{
    public const TECHNICAL_NAME = 'pickware_shipping_commercial_invoice';
    public const FILENAME_PREFIX = 'commercial_invoice_';

    public function __construct()
    {
        parent::__construct(
            self::TECHNICAL_NAME,
            [
                'de-DE' => 'Handelsrechnung',
                'en-GB' => 'Commercial invoice',
            ],
            self::FILENAME_PREFIX,
        );
    }
}
