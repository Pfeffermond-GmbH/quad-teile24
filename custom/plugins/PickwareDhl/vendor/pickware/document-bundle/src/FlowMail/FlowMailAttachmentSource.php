<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\FlowMail;

use Shopware\Core\Framework\Context;

/**
 * Lets the "send email" flow action attach the documents of a Pickware document type that belong to the flow's order.
 */
interface FlowMailAttachmentSource
{
    public const SERVICE_TAG = 'pickware_document.flow_mail_attachment_source';

    public function getDocumentTypeTechnicalName(): string;

    public function isAvailable(): bool;

    /**
     * @return list<FlowMailAttachment>
     */
    public function getAttachmentsOfOrder(string $orderId, Context $context): array;
}
