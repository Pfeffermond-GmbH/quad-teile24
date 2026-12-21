<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Flow;

use Pickware\ShippingBundle\Installation\Documents\ReturnLabelQrCodeDocumentType;

class ReturnLabelQrCodeFlowMailAttachmentSource extends AbstractShipmentDocumentFlowMailAttachmentSource
{
    public function getDocumentTypeTechnicalName(): string
    {
        return ReturnLabelQrCodeDocumentType::TECHNICAL_NAME;
    }

    protected function getAttachmentFileName(string $orderNumber, int $position, ?string $mimeType): string
    {
        return sprintf('return-label-%s-qr-code-%d.png', $orderNumber, $position);
    }
}
