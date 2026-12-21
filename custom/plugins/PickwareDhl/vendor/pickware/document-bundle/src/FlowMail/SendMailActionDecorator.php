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

use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\Action\SendMailAction;
use Shopware\Core\Content\Flow\Dispatching\DelayableAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

#[AsDecorator(SendMailAction::class)]
class SendMailActionDecorator extends FlowAction implements DelayableAction
{
    public function __construct(
        #[AutowireDecorated]
        private readonly FlowAction $decorated,
        private readonly FlowMailAttachmentSourceRegistry $attachmentSourceRegistry,
    ) {}

    public static function getName(): string
    {
        return SendMailAction::getName();
    }

    /**
     * @return array<string>
     */
    public function requirements(): array
    {
        return $this->decorated->requirements();
    }

    public function handleFlow(StorableFlow $flow): void
    {
        if ($this->shouldSkipMail(FlowMailAttachmentConfig::fromFlowActionConfig($flow->getConfig()), $flow)) {
            return;
        }

        $this->decorated->handleFlow($flow);
    }

    private function shouldSkipMail(FlowMailAttachmentConfig $attachmentConfig, StorableFlow $flow): bool
    {
        if (!$attachmentConfig->shouldSkipMailWithoutDocuments()) {
            return false;
        }
        // Without a source for any selected type, e.g. after the plugin offering it was removed, the mail is sent as usual.
        $offeredDocumentTypeTechnicalNames = array_intersect(
            $attachmentConfig->getDocumentTypeTechnicalNames(),
            $this->attachmentSourceRegistry->getDocumentTypeTechnicalNames(),
        );
        if ($offeredDocumentTypeTechnicalNames === []) {
            return false;
        }
        if (!$flow->hasData(OrderAware::ORDER_ID)) {
            return true;
        }

        return $this->attachmentSourceRegistry->getAttachmentsOfOrder(
            $attachmentConfig->getDocumentTypeTechnicalNames(),
            $flow->getData(OrderAware::ORDER_ID),
            $flow->getContext(),
        ) === [];
    }
}
