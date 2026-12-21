<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Mail;

use League\Flysystem\FilesystemOperator;
use Pickware\DalBundle\ContextFactory;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\Model\DocumentCollection;
use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelQrCodeDocumentType;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeEntity;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Mail\Service\AbstractMailService;
use Shopware\Core\Content\Mail\Service\MailService;
use Shopware\Core\Content\MailTemplate\MailTemplateCollection;
use Shopware\Core\Content\MailTemplate\MailTemplateDefinition;
use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class LabelMailerService
{
    private const SHOP_NAME_CONFIG_KEY = 'core.basicInformation.shopName';

    private EntityManager $entityManager;
    private AbstractMailService $shopwareMailService;
    private SystemConfigService $systemConfigService;
    private ContextFactory $contextFactory;
    private FilesystemOperator $documentBundleFileSystem;

    public function __construct(
        EntityManager $entityManager,
        #[Autowire(service: MailService::class)]
        AbstractMailService $shopwareMailService,
        SystemConfigService $systemConfigService,
        ContextFactory $contextFactory,
        #[Autowire(service: 'pickware_document_bundle.filesystem.private')]
        FilesystemOperator $documentBundleFileSystem,
    ) {
        $this->entityManager = $entityManager;
        $this->shopwareMailService = $shopwareMailService;
        $this->systemConfigService = $systemConfigService;
        $this->contextFactory = $contextFactory;
        $this->documentBundleFileSystem = $documentBundleFileSystem;
    }

    public function sendReturnLabelsOfShipmentToOrderCustomer(
        string $shipmentId,
        string $orderId,
        Context $context,
    ): void {
        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->findByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, [
            'documents',
            'carrier',
            'trackingCodes.documents',
        ]);
        if (!$shipment) {
            throw LabelMailerException::shipmentNotFound($shipmentId);
        }

        $returnLabelDocuments = $shipment->getDocuments()->filterByProperty(
            'documentTypeTechnicalName',
            ReturnLabelDocumentType::TECHNICAL_NAME,
        );
        $returnLabelQrCodeDocuments = $shipment->getDocuments()->filterByProperty(
            'documentTypeTechnicalName',
            ReturnLabelQrCodeDocumentType::TECHNICAL_NAME,
        );
        if ($returnLabelDocuments->count() === 0 && $returnLabelQrCodeDocuments->count() === 0) {
            throw LabelMailerException::shipmentHasNoReturnLabelDocuments($shipmentId);
        }

        // Retrieve mail template and order in correct language
        $orderContext = $this->contextFactory->deriveOrderContext($orderId, $context);
        $orderContext->setConsiderInheritance(true);

        $returnLabelMailTemplate = $this->findCarrierReturnLabelMailTemplate($shipment->getCarrierTechnicalName(), $orderContext);
        if (!$returnLabelMailTemplate) {
            throw LabelMailerException::noMailTemplateConfiguredForCarrier(
                $shipment->getCarrier()->getName(),
            );
        }

        /** @var OrderEntity $order */
        $order = $this->entityManager->findByPrimaryKey(OrderDefinition::class, $orderId, $orderContext, [
            'orderCustomer.salutation',
        ]);
        $orderCustomer = $order->getOrderCustomer();
        $salesChannelId = $order->getSalesChannelId();
        $shopName = $this->systemConfigService->get(self::SHOP_NAME_CONFIG_KEY, $salesChannelId);

        $sent = $this->sendReturnLabelMail(
            recipientEmail: $orderCustomer->getEmail(),
            recipientName: sprintf('%s %s', $orderCustomer->getFirstName(), $orderCustomer->getLastName()),
            salesChannelId: $salesChannelId,
            mailTemplate: $returnLabelMailTemplate,
            returnLabelDocuments: $returnLabelDocuments,
            returnLabelQrCodes: $this->getReturnLabelQrCodes($shipment, $returnLabelQrCodeDocuments, sprintf('return-label-%s', $order->getOrderNumber())),
            attachmentFileNameWithoutExtension: sprintf('return-label-%s', $order->getOrderNumber()),
            templateData: [
                'order' => $order,
                'customerAddress' => $this->getCustomerAddress($shipment),
                'shopName' => $shopName,
                'returnLabelDocuments' => $returnLabelDocuments,
            ],
            context: $context,
        );
        if (!$sent) {
            throw LabelMailerException::failedToRenderMailTemplate($returnLabelMailTemplate->getMailTemplateType()->getName());
        }
    }

    public function sendReturnLabelsOfShipmentWithoutOrderToCustomer(string $shipmentId, Context $context): void
    {
        /** @var ShipmentEntity|null $shipment */
        $shipment = $this->entityManager->findByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, [
            'documents',
            'carrier',
            'orders',
            'salesChannel',
            'trackingCodes.documents',
        ]);
        if (!$shipment) {
            throw LabelMailerValidationException::shipmentNotFound($shipmentId);
        }
        if ($shipment->getOrders()->count() > 0) {
            throw LabelMailerValidationException::shipmentBelongsToAnOrder($shipmentId);
        }
        $salesChannel = $shipment->getSalesChannel();
        if ($salesChannel === null) {
            throw LabelMailerValidationException::shipmentHasNoSalesChannel($shipmentId);
        }

        $returnLabelDocuments = $shipment->getDocuments()->filterByProperty(
            'documentTypeTechnicalName',
            ReturnLabelDocumentType::TECHNICAL_NAME,
        );
        $returnLabelQrCodeDocuments = $shipment->getDocuments()->filterByProperty(
            'documentTypeTechnicalName',
            ReturnLabelQrCodeDocumentType::TECHNICAL_NAME,
        );
        if ($returnLabelDocuments->count() === 0 && $returnLabelQrCodeDocuments->count() === 0) {
            throw LabelMailerValidationException::shipmentHasNoReturnLabelDocuments($shipmentId);
        }

        $customerAddress = $this->getCustomerAddress($shipment);
        if ($customerAddress->getEmail() === '') {
            throw LabelMailerValidationException::customerAddressHasNoEmail($shipmentId);
        }

        $salesChannelContext = $this->contextFactory->createLocalizedContext(
            $salesChannel->getLanguageId(),
            $context,
        );
        $salesChannelContext->setConsiderInheritance(true);
        $mailTemplate = $this->findCarrierReturnLabelMailTemplate($shipment->getCarrierTechnicalName(), $salesChannelContext);
        if (!$mailTemplate) {
            throw LabelMailerException::noMailTemplateConfiguredForCarrier($shipment->getCarrier()->getName());
        }

        $shopName = $this->systemConfigService->get(self::SHOP_NAME_CONFIG_KEY, $salesChannel->getId());
        $sent = $this->sendReturnLabelMail(
            recipientEmail: $customerAddress->getEmail(),
            recipientName: $customerAddress->getFullName(),
            salesChannelId: $salesChannel->getId(),
            mailTemplate: $mailTemplate,
            returnLabelDocuments: $returnLabelDocuments,
            returnLabelQrCodes: $this->getReturnLabelQrCodes($shipment, $returnLabelQrCodeDocuments, 'return-label'),
            attachmentFileNameWithoutExtension: 'return-label',
            templateData: [
                'order' => null,
                'shipment' => $shipment,
                'customerAddress' => $customerAddress,
                'shopName' => $shopName,
                'returnLabelDocuments' => $returnLabelDocuments,
            ],
            context: $context,
        );
        if (!$sent) {
            throw LabelMailerException::failedToRenderMailTemplate($mailTemplate->getMailTemplateType()->getName());
        }
    }

    private function getCustomerAddress(ShipmentEntity $shipment): Address
    {
        $shipmentBlueprint = $shipment->getShipmentBlueprint();

        return $shipment->getIsReturnShipment() ? $shipmentBlueprint->getSenderAddress() : $shipmentBlueprint->getReceiverAddress();
    }

    private function findCarrierReturnLabelMailTemplate(string $carrierTechnicalName, Context $context): ?MailTemplateEntity
    {
        /** @var MailTemplateCollection $returnLabelMailTemplates */
        $returnLabelMailTemplates = $this->entityManager->findBy(
            MailTemplateDefinition::class,
            ['mailTemplateType.pickwareShippingCarriersReturnLabel.technicalName' => $carrierTechnicalName],
            $context,
            ['mailTemplateType'],
        );

        return $returnLabelMailTemplates->first();
    }

    /**
     * @return list<array{document: DocumentEntity, fileName: string, returnId: ?string}>
     */
    private function getReturnLabelQrCodes(
        ShipmentEntity $shipment,
        DocumentCollection $qrCodeDocuments,
        string $attachmentFileNameWithoutExtension,
    ): array {
        $qrCodes = [];
        foreach (array_values($qrCodeDocuments->getElements()) as $index => $qrCodeDocument) {
            $trackingCode = $shipment->getTrackingCodes()->filter(
                fn(TrackingCodeEntity $trackingCode) => $trackingCode->getDocuments()->has($qrCodeDocument->getId()),
            )->first();
            $qrCodes[] = [
                'document' => $qrCodeDocument,
                // The mail templates embed each QR code by referencing this file name as "cid:<fileName>".
                'fileName' => sprintf('%s-qr-code-%d.png', $attachmentFileNameWithoutExtension, $index + 1),
                'returnId' => $trackingCode?->getMetaInformation()['returnId'] ?? null,
            ];
        }

        return $qrCodes;
    }

    /**
     * @param list<array{document: DocumentEntity, fileName: string, returnId: ?string}> $returnLabelQrCodes
     * @param array<string, mixed> $templateData
     */
    private function sendReturnLabelMail(
        string $recipientEmail,
        string $recipientName,
        string $salesChannelId,
        MailTemplateEntity $mailTemplate,
        DocumentCollection $returnLabelDocuments,
        array $returnLabelQrCodes,
        string $attachmentFileNameWithoutExtension,
        array $templateData,
        Context $context,
    ): bool {
        $message = $this->shopwareMailService->send([
            'salesChannelId' => $salesChannelId,
            'recipients' => [
                $recipientEmail => $recipientName,
            ],
            'contentHtml' => $mailTemplate->getContentHtml(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'binAttachments' => [
                ...array_values($returnLabelDocuments->map(
                    fn(DocumentEntity $document) => [
                        'content' => $this->documentBundleFileSystem->read($document->getPathInPrivateFileSystem()),
                        'fileName' => sprintf('%s.pdf', $attachmentFileNameWithoutExtension),
                        'mimeType' => $document->getMimeType(),
                    ],
                )),
                ...array_map(
                    fn(array $qrCode) => [
                        'content' => $this->documentBundleFileSystem->read($qrCode['document']->getPathInPrivateFileSystem()),
                        'fileName' => $qrCode['fileName'],
                        'mimeType' => $qrCode['document']->getMimeType(),
                    ],
                    $returnLabelQrCodes,
                ),
            ],
        ], $context, [
            ...$templateData,
            'returnLabelQrCodes' => array_map(
                fn(array $qrCode) => [
                    'fileName' => $qrCode['fileName'],
                    'returnId' => $qrCode['returnId'],
                ],
                $returnLabelQrCodes,
            ),
        ]);

        return $message !== null;
    }
}
