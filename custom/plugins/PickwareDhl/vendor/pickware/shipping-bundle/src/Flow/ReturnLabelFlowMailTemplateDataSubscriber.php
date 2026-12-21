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
use Pickware\DocumentBundle\Document\Model\DocumentCollection;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachment;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachmentConfig;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeCollection;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeDefinition;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeEntity;
use Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\MailAware;
use Shopware\Core\Framework\Event\OrderAware;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Gives the carriers' return label mail templates the variables that the manual return label mail gives them.
 */
class ReturnLabelFlowMailTemplateDataSubscriber implements EventSubscriberInterface
{
    private const SHOP_NAME_CONFIG_KEY = 'core.basicInformation.shopName';

    public function __construct(
        private readonly ReturnLabelFlowMailAttachmentSource $returnLabelAttachmentSource,
        private readonly ReturnLabelQrCodeFlowMailAttachmentSource $returnLabelQrCodeAttachmentSource,
        private readonly EntityManager $entityManager,
        private readonly SystemConfigService $systemConfigService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [FlowSendMailActionEvent::class => 'addReturnLabelTemplateData'];
    }

    public function addReturnLabelTemplateData(FlowSendMailActionEvent $event): void
    {
        $flow = $event->getStorableFlow();
        $mailTemplateTypeId = $event->getMailTemplate()->getMailTemplateTypeId();
        if (
            !$flow->hasData(OrderAware::ORDER_ID)
            || $mailTemplateTypeId === null
            || !$this->isReturnLabelMailTemplateType($mailTemplateTypeId, $event->getContext())
        ) {
            return;
        }

        $orderId = $flow->getData(OrderAware::ORDER_ID);
        $documentTypeTechnicalNames = FlowMailAttachmentConfig::fromFlowActionConfig($flow->getConfig())
            ->getDocumentTypeTechnicalNames();
        $returnLabelAttachments = $this->getSelectedAttachments(
            $this->returnLabelAttachmentSource,
            $documentTypeTechnicalNames,
            $orderId,
            $event->getContext(),
        );
        $returnLabelQrCodeAttachments = $this->getSelectedAttachments(
            $this->returnLabelQrCodeAttachmentSource,
            $documentTypeTechnicalNames,
            $orderId,
            $event->getContext(),
        );

        $flow->setData('returnLabelDocuments', $this->getDocuments($returnLabelAttachments, $event->getContext()));
        $flow->setData('returnLabelQrCodes', $this->getQrCodes($returnLabelQrCodeAttachments, $event->getContext()));
        $flow->setData('shopName', $this->systemConfigService->get(
            self::SHOP_NAME_CONFIG_KEY,
            $flow->getData(MailAware::SALES_CHANNEL_ID),
        ));
    }

    private function isReturnLabelMailTemplateType(string $mailTemplateTypeId, Context $context): bool
    {
        return $this->entityManager->findIdsBy(
            CarrierDefinition::class,
            ['returnLabelMailTemplateType.id' => $mailTemplateTypeId],
            $context,
        ) !== [];
    }

    /**
     * @param list<string> $documentTypeTechnicalNames
     * @return list<FlowMailAttachment>
     */
    private function getSelectedAttachments(
        AbstractShipmentDocumentFlowMailAttachmentSource $attachmentSource,
        array $documentTypeTechnicalNames,
        string $orderId,
        Context $context,
    ): array {
        if (!in_array($attachmentSource->getDocumentTypeTechnicalName(), $documentTypeTechnicalNames, true)) {
            return [];
        }

        return $attachmentSource->getAttachmentsOfOrder($orderId, $context);
    }

    /**
     * @param list<FlowMailAttachment> $attachments
     */
    private function getDocuments(array $attachments, Context $context): DocumentCollection
    {
        if ($attachments === []) {
            return new DocumentCollection();
        }

        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(
            DocumentDefinition::class,
            ['id' => array_map(fn(FlowMailAttachment $attachment) => $attachment->getDocumentId(), $attachments)],
            $context,
        );

        return $documents;
    }

    /**
     * @param list<FlowMailAttachment> $attachments
     * @return list<array{fileName: string, returnId: ?string}>
     */
    private function getQrCodes(array $attachments, Context $context): array
    {
        if ($attachments === []) {
            return [];
        }

        /** @var TrackingCodeCollection $trackingCodes */
        $trackingCodes = $this->entityManager->findBy(
            TrackingCodeDefinition::class,
            ['documents.id' => array_map(fn(FlowMailAttachment $attachment) => $attachment->getDocumentId(), $attachments)],
            $context,
            ['documents'],
        );

        return array_map(
            fn(FlowMailAttachment $attachment) => [
                'fileName' => $attachment->getFileName(),
                'returnId' => $trackingCodes->filter(
                    fn(TrackingCodeEntity $trackingCode) => $trackingCode->getDocuments()->has($attachment->getDocumentId()),
                )->first()?->getMetaInformation()['returnId'] ?? null,
            ],
            $attachments,
        );
    }
}
