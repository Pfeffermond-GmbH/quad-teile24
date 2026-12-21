<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation\Steps;

use Pickware\InstallationLibrary\DocumentType\DocumentTypeInstaller;
use Pickware\ShippingBundle\OrderDocumentTransmission\CommercialInvoiceOrderDocumentType;
use Pickware\ShippingBundle\OrderDocumentTransmission\CustomsDocumentType;
use Shopware\Core\Framework\Context;

class InstallOrderDocumentTypesInstallationStep
{
    public function __construct(
        private readonly DocumentTypeInstaller $documentTypeInstaller,
    ) {}

    public function install(Context $context): void
    {
        $this->documentTypeInstaller->installDocumentType(new CustomsDocumentType(), $context);
        $this->documentTypeInstaller->installDocumentType(new CommercialInvoiceOrderDocumentType(), $context);
    }
}
