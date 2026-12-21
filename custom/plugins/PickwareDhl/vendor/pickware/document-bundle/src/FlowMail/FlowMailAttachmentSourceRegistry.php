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
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class FlowMailAttachmentSourceRegistry
{
    /**
     * @param iterable<FlowMailAttachmentSource> $attachmentSources
     */
    public function __construct(
        #[AutowireIterator(FlowMailAttachmentSource::SERVICE_TAG)]
        private readonly iterable $attachmentSources,
    ) {}

    /**
     * @return list<string>
     */
    public function getDocumentTypeTechnicalNames(): array
    {
        $documentTypeTechnicalNames = [];
        foreach ($this->getAvailableAttachmentSources() as $attachmentSource) {
            $documentTypeTechnicalNames[] = $attachmentSource->getDocumentTypeTechnicalName();
        }

        return $documentTypeTechnicalNames;
    }

    /**
     * @param list<string> $documentTypeTechnicalNames
     * @return list<FlowMailAttachment>
     */
    public function getAttachmentsOfOrder(array $documentTypeTechnicalNames, string $orderId, Context $context): array
    {
        $attachments = [];
        foreach ($this->getAvailableAttachmentSources() as $attachmentSource) {
            if (!in_array($attachmentSource->getDocumentTypeTechnicalName(), $documentTypeTechnicalNames, true)) {
                continue;
            }
            $attachments = [
                ...$attachments,
                ...$attachmentSource->getAttachmentsOfOrder($orderId, $context),
            ];
        }

        return $attachments;
    }

    /**
     * @return list<FlowMailAttachmentSource>
     */
    private function getAvailableAttachmentSources(): array
    {
        $availableAttachmentSources = [];
        foreach ($this->attachmentSources as $attachmentSource) {
            if ($attachmentSource->isAvailable()) {
                $availableAttachmentSources[] = $attachmentSource;
            }
        }

        return $availableAttachmentSources;
    }
}
