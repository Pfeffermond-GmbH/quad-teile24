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

use League\Flysystem\FilesystemOperator;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\Model\DocumentCollection;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FlowMailAttachmentSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly FlowMailAttachmentSourceRegistry $attachmentSourceRegistry,
        private readonly EntityManager $entityManager,
        #[Autowire(service: 'pickware_document_bundle.filesystem.private')]
        private readonly FilesystemOperator $privateFileSystem,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [FlowSendMailActionEvent::class => 'attachDocuments'];
    }

    public function attachDocuments(FlowSendMailActionEvent $event): void
    {
        $flow = $event->getStorableFlow();
        $documentTypeTechnicalNames = FlowMailAttachmentConfig::fromFlowActionConfig($flow->getConfig())
            ->getDocumentTypeTechnicalNames();
        if ($documentTypeTechnicalNames === [] || !$flow->hasData(OrderAware::ORDER_ID)) {
            return;
        }

        $flowMailAttachments = $this->attachmentSourceRegistry->getAttachmentsOfOrder(
            $documentTypeTechnicalNames,
            $flow->getData(OrderAware::ORDER_ID),
            $event->getContext(),
        );
        if ($flowMailAttachments === []) {
            return;
        }

        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(
            DocumentDefinition::class,
            ['id' => array_map(fn(FlowMailAttachment $attachment) => $attachment->getDocumentId(), $flowMailAttachments)],
            $event->getContext(),
        );

        $attachments = $event->getDataBag()->all('binAttachments');
        foreach ($flowMailAttachments as $flowMailAttachment) {
            $document = $documents->get($flowMailAttachment->getDocumentId());
            $attachments[] = [
                'content' => $this->privateFileSystem->read($document->getPathInPrivateFileSystem()),
                'fileName' => $flowMailAttachment->getFileName(),
                'mimeType' => $document->getMimeType(),
            ];
        }
        $event->getDataBag()->set('binAttachments', $attachments);
    }
}
