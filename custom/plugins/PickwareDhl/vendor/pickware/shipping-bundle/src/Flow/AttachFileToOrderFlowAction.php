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

use Pickware\DalBundle\EntityManager;
use Pickware\ShopwareExtensionsBundle\OrderDocument\OrderDocumentService;
use Shopware\Core\Checkout\Document\DocumentCollection;
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Checkout\Document\DocumentEntity;
use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\DelayableAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('flow.action', ['key' => self::ACTION_NAME])]
class AttachFileToOrderFlowAction extends FlowAction implements DelayableAction
{
    public const ACTION_NAME = 'action.pickware-shipping.attach-file-to-order';
    public const SOURCE_MEDIA_ID_DOCUMENT_CONFIG_KEY = 'pickwareSourceMediaId';
    private const PDF_MIME_TYPE = 'application/pdf';

    public function __construct(
        private readonly OrderDocumentService $orderDocumentService,
        private readonly EntityManager $entityManager,
        private readonly MediaService $mediaService,
    ) {}

    public static function getName(): string
    {
        return self::ACTION_NAME;
    }

    /**
     * @return list<string>
     */
    public function requirements(): array
    {
        return [OrderAware::class];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        if (!$flow->hasData(OrderAware::ORDER_ID)) {
            return;
        }
        $orderId = $flow->getData(OrderAware::ORDER_ID);
        $documentTypeId = $flow->getConfig()['documentTypeId'];
        $mediaId = $flow->getConfig()['mediaId'];
        $context = $flow->getContext();

        if ($this->orderHasDocumentFromMedia($orderId, $mediaId, $context)) {
            return;
        }

        /** @var MediaEntity|null $media */
        $media = $this->entityManager->findByPrimaryKey(MediaDefinition::class, $mediaId, $context);
        if ($media?->getMimeType() !== self::PDF_MIME_TYPE) {
            // The file can be deleted or replaced after the flow was configured, and the flow builder has no error UX.
            return;
        }

        $this->orderDocumentService->uploadDocument(
            $orderId,
            $documentTypeId,
            $context,
            [
                'documentConfig' => [self::SOURCE_MEDIA_ID_DOCUMENT_CONFIG_KEY => $mediaId],
                'documentFile' => [
                    'mimeType' => self::PDF_MIME_TYPE,
                    'extension' => 'pdf',
                    'content' => $context->scope(
                        Context::SYSTEM_SCOPE,
                        fn(Context $systemContext): string => $this->mediaService->loadFile($mediaId, $systemContext),
                    ),
                ],
            ],
        );
    }

    private function orderHasDocumentFromMedia(string $orderId, string $mediaId, Context $context): bool
    {
        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(
            DocumentDefinition::class,
            ['orderId' => $orderId],
            $context,
        );

        return $documents->filter(
            fn(DocumentEntity $document) => ($document->getConfig()['custom'][self::SOURCE_MEDIA_ID_DOCUMENT_CONFIG_KEY] ?? null) === $mediaId,
        )->count() > 0;
    }
}
