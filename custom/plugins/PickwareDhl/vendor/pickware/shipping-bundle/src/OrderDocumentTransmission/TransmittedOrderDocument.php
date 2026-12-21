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

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class TransmittedOrderDocument
{
    public function __construct(
        private readonly string $orderDocumentId,
        private readonly string $documentTypeTechnicalName,
        private readonly string $fileName,
        private readonly string $mimeType,
        private readonly string $content,
        private readonly TranslatedText $documentTypeName,
    ) {}

    public function getOrderDocumentId(): string
    {
        return $this->orderDocumentId;
    }

    public function getDocumentTypeTechnicalName(): string
    {
        return $this->documentTypeTechnicalName;
    }

    public function getDocumentTypeName(): TranslatedText
    {
        return $this->documentTypeName;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getContent(): string
    {
        return $this->content;
    }
}
