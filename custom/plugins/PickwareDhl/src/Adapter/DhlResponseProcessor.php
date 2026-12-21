<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Adapter;

use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\DocumentContentsService;
use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Pickware\DocumentBundle\Document\PageFormat;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\AddressVerification\DhlAddressValidationMessageMapper;
use Pickware\PickwareDhl\Api\DhlPickupLocation;
use Pickware\PickwareDhl\Api\DhlPostNumber;
use Pickware\PickwareDhl\Api\DhlShipmentWarning;
use Pickware\PickwareDhl\DhlHelpcenterArticle;
use Pickware\PickwareDhl\Installation\DhlCarrier;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;
use Pickware\ShippingBundle\Installation\Documents\CustomsDeclarationDocumentType;
use Pickware\ShippingBundle\Installation\Documents\OtherDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelQrCodeDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ShippingLabelDocumentType;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\Model\ShipmentCollection;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeDefinition;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationDescription;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationFailureReason;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationResult;
use Psr\Http\Message\ResponseInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use stdClass;

class DhlResponseProcessor
{
    // DHL hints on almost every international label that the weight equals the goods' net weight and that it
    // defaulted the endorsement, which buries the hints that need attention.
    private const IGNORED_WARNING_PROPERTIES = [
        'details.weight',
        'services.endorsement',
    ];

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly DocumentContentsService $documentContentsService,
        private readonly DhlAddressValidationMessageMapper $addressValidationMessageMapper,
    ) {}

    /**
     * @param PickwareShipmentDhlShipmentCreationItemMapping[] $pickwareShipmentDhlShipmentCreationItemMappings
     * @return ShipmentsOperationResult[]
     */
    public function processCreateLabelsResponse(
        array $pickwareShipmentDhlShipmentCreationItemMappings,
        DhlLabelSize $labelSize,
        Context $context,
    ): array {
        $pickwareShipmentIds = array_values(array_unique(array_map(
            fn(PickwareShipmentDhlShipmentCreationItemMapping $mapping) => $mapping->getPickwareShipmentId(),
            $pickwareShipmentDhlShipmentCreationItemMappings,
        )));

        /** @var ShipmentCollection $pickwareShipments */
        $pickwareShipments = $this->entityManager->findBy(
            ShipmentDefinition::class,
            ['id' => $pickwareShipmentIds],
            $context,
        );

        $pickwareShipmentOperationResults = [];
        $pickwareShipmentId = null;
        $parcelIndex = 0;
        foreach ($pickwareShipmentDhlShipmentCreationItemMappings as $mapping) {
            if ($pickwareShipmentId !== $mapping->getPickwareShipmentId()) {
                $pickwareShipmentId = $mapping->getPickwareShipmentId();
                $parcelIndex = 0;
            } else {
                $parcelIndex += 1;
            }
            $dhlShipmentCreationItem = $mapping->getDhlShipmentCreationItem();
            /** @var ShipmentEntity $pickwareShipment */
            $pickwareShipment = $pickwareShipments->get($pickwareShipmentId);

            $operationDescription = ShipmentsOperationDescription::createLabels($pickwareShipment->getShipmentBlueprint(), $pickwareShipment->getIsReturnShipment(), $parcelIndex + 1);

            if ($dhlShipmentCreationItem->sstatus->status !== 200) {
                $errorMessages = array_values(array_unique(array_map(
                    fn(stdClass $validationMessage) => $validationMessage->validationMessage,
                    $dhlShipmentCreationItem->validationMessages,
                )));

                $errors = array_map(self::createLabelError(...), $errorMessages);

                $hasReceiverAddressError = array_filter(
                    $dhlShipmentCreationItem->validationMessages,
                    $this->addressValidationMessageMapper->isReceiverAddressError(...),
                ) !== [];
                $pickwareShipmentsOperationResult = ShipmentsOperationResult::createFailedOperationResultFromSource(
                    [$pickwareShipmentId],
                    $operationDescription,
                    DhlAdapter::ERROR_SOURCE_LABEL,
                    DhlCarrier::TECHNICAL_NAME,
                    $errors,
                    failureReasons: $hasReceiverAddressError ? [ShipmentsOperationFailureReason::ReceiverAddressRejected] : [],
                );
            } else {
                $pickwareShipmentsOperationResult = ShipmentsOperationResult::createSuccessfulOperationResultWithWarnings(
                    [$pickwareShipmentId],
                    $operationDescription,
                    [
                        ...self::getPostNumberWarnings($pickwareShipment->getShipmentBlueprint()->getReceiverAddress()),
                        ...array_map(
                            fn(string $warning) => new JsonApiError([
                                'detail' => $warning,
                                'meta' => ['source' => DhlCarrier::TECHNICAL_NAME],
                            ]),
                            array_values(array_unique(array_map(
                                fn(stdClass $validationMessage) => $validationMessage->validationMessage,
                                array_filter(
                                    $dhlShipmentCreationItem->validationMessages ?? [],
                                    fn(stdClass $validationMessage) => !in_array($validationMessage->property ?? null, self::IGNORED_WARNING_PROPERTIES, true),
                                ),
                            ))),
                        ),
                    ],
                );
            }

            $pickwareShipmentOperationResults[] = $pickwareShipmentsOperationResult;
            if (!$pickwareShipmentsOperationResult->isSuccessful()) {
                continue;
            }

            $customerReference = $pickwareShipment->getShipmentBlueprint()->getParcels()[$parcelIndex]->getCustomerReference();
            $labelDocumentFileNameSuffix = $customerReference ? sprintf('-%s', $customerReference) : '';
            $this->createLabelDocument($pickwareShipment, $dhlShipmentCreationItem, $labelSize, $labelDocumentFileNameSuffix, $context);

            // Save return label document to database if one is contained in the request
            if (isset($dhlShipmentCreationItem->returnLabel)) {
                $this->createReturnLabelDocument($pickwareShipment, $dhlShipmentCreationItem, $labelSize, $labelDocumentFileNameSuffix, $context);
            }

            // Save export documents to database if one is contained in the request
            if (isset($dhlShipmentCreationItem->customsDoc)) {
                $this->createExportLabelDocument($pickwareShipment, $dhlShipmentCreationItem, $labelDocumentFileNameSuffix, $context);
            }

            if (isset($dhlShipmentCreationItem->codLabel)) {
                $this->createCashOnDeliveryDocument($pickwareShipment, $dhlShipmentCreationItem, $labelDocumentFileNameSuffix, $context);
            }
        }

        return $pickwareShipmentOperationResults;
    }

    /**
     * @return list<LocalizableJsonApiError>
     */
    private static function getPostNumberWarnings(Address $receiverAddress): array
    {
        if (
            !DhlPickupLocation::isPostOffice($receiverAddress)
            || $receiverAddress->getAddressAddition() === ''
            || DhlPostNumber::fromAddressAddition($receiverAddress->getAddressAddition()) !== null
        ) {
            return [];
        }

        return [DhlShipmentWarning::postNumberNotRecognized($receiverAddress->getAddressAddition())];
    }

    public function processCreateReturnShipmentOrderResponse(
        ResponseInterface $response,
        string $shipmentId,
        ?string $customerReference,
        Context $context,
    ): void {
        $responseJson = Json::decodeToObject((string)$response->getBody());

        $labelDocumentFileNameSuffix = $customerReference ? sprintf('-%s', $customerReference) : '';

        if (isset($responseJson->label)) {
            $returnDocumentId = $this->documentContentsService->saveStringAsDocument(
                base64_decode($responseJson->label->b64),
                $context,
                [
                    'fileName' => sprintf('return-label-dhl%s.pdf', $labelDocumentFileNameSuffix),
                    'mimeType' => 'application/pdf',
                    'orientation' => DocumentEntity::ORIENTATION_PORTRAIT,
                    'documentTypeTechnicalName' => ReturnLabelDocumentType::TECHNICAL_NAME,
                    'pageFormat' => DhlLabelSize::A4SelfprintReturn->getPageFormat(),
                    'extensions' => [
                        'pickwareShippingShipments' => [
                            [
                                'id' => $shipmentId,
                            ],
                        ],
                    ],
                ],
            );

            $returnShipmentNumber = $responseJson->shipmentNo;
            $returnDocumentIds = [$returnDocumentId];
            if (isset($responseJson->qrLabel)) {
                $returnDocumentIds[] = $this->documentContentsService->saveStringAsDocument(
                    base64_decode($responseJson->qrLabel->b64),
                    $context,
                    [
                        'fileName' => sprintf('return-label-qr-code-dhl%s.png', $labelDocumentFileNameSuffix),
                        'mimeType' => 'image/png',
                        'documentTypeTechnicalName' => ReturnLabelQrCodeDocumentType::TECHNICAL_NAME,
                        'extensions' => [
                            'pickwareShippingShipments' => [
                                [
                                    'id' => $shipmentId,
                                ],
                            ],
                        ],
                    ],
                );
            }

            $trackingCodePayload = [
                'id' => Uuid::randomHex(),
                'trackingCode' => $returnShipmentNumber,
                'trackingUrl' => DhlAdapter::getTrackingUrlForShipmentNumbers([$returnShipmentNumber]),
                'metaInformation' => [
                    'type' => DhlAdapter::TRACKING_CODE_TYPE_RETURN_SHIPMENT_NUMBER,
                    // The acceptance point enters this ID when it cannot scan the QR code.
                    'returnId' => sprintf('RET%s', $returnShipmentNumber),
                ],
                'shipmentId' => $shipmentId,
                'shippingDirection' => ShippingDirection::Incoming,
                'documents' => array_map(fn(string $documentId) => ['id' => $documentId], $returnDocumentIds),
            ];

            $this->entityManager->create(TrackingCodeDefinition::class, [$trackingCodePayload], $context);
        }
    }

    private function createLabelDocument(ShipmentEntity $shipment, stdClass $shipmentData, DhlLabelSize $labelSize, string $labelDocumentFileNameSuffix, Context $context): void
    {
        $shipmentNumber = $shipmentData->shipmentNo;

        $documentId = $this->saveDocument(
            $shipmentData->label,
            sprintf('shipping-label-dhl%s', $labelDocumentFileNameSuffix),
            ShippingLabelDocumentType::TECHNICAL_NAME,
            $labelSize->getPageFormat(),
            $labelSize->getOrientation(),
            $shipment->getId(),
            $context,
        );

        $trackingCodesPayload = [
            'id' => Uuid::randomHex(),
            'trackingCode' => $shipmentNumber,
            'trackingUrl' => DhlAdapter::getTrackingUrlForShipmentNumbers([$shipmentNumber]),
            'metaInformation' => [
                'type' => DhlAdapter::TRACKING_CODE_TYPE_SHIPMENT_NUMBER,
            ],
            'shipmentId' => $shipment->getId(),
            'shippingDirection' => ShippingDirection::Outgoing,
            'documents' => [
                [
                    'id' => $documentId,
                ],
            ],
        ];
        $this->entityManager->create(TrackingCodeDefinition::class, [$trackingCodesPayload], $context);
    }

    private function createReturnLabelDocument(ShipmentEntity $shipment, stdClass $shipmentData, DhlLabelSize $labelSize, string $labelDocumentFileNameSuffix, Context $context): void
    {
        $returnShipmentNumber = $shipmentData->returnShipmentNo ?? null;

        $returnDocumentId = $this->saveDocument(
            $shipmentData->returnLabel,
            sprintf('return-label-dhl%s', $labelDocumentFileNameSuffix),
            ReturnLabelDocumentType::TECHNICAL_NAME,
            $labelSize->getPageFormat(),
            $labelSize->getOrientation(),
            $shipment->getId(),
            $context,
        );

        if ($returnShipmentNumber) {
            $trackingCodePayload = [
                'id' => Uuid::randomHex(),
                'trackingCode' => $returnShipmentNumber,
                'trackingUrl' => DhlAdapter::getTrackingUrlForShipmentNumbers([$returnShipmentNumber]),
                'metaInformation' => [
                    'type' => DhlAdapter::TRACKING_CODE_TYPE_RETURN_SHIPMENT_NUMBER,
                ],
                'shippingDirection' => ShippingDirection::Incoming,
                'shipmentId' => $shipment->getId(),
                'documents' => [
                    [
                        'id' => $returnDocumentId,
                    ],
                ],
            ];
            $this->entityManager->create(TrackingCodeDefinition::class, [$trackingCodePayload], $context);
        }
    }

    private function createExportLabelDocument(ShipmentEntity $shipment, stdClass $shipmentData, string $labelDocumentFileNameSuffix, Context $context): void
    {
        $this->saveDocument(
            $shipmentData->customsDoc,
            sprintf('export-document-dhl%s', $labelDocumentFileNameSuffix),
            CustomsDeclarationDocumentType::TECHNICAL_NAME,
            PageFormat::createDinPageFormat('A4'),
            DocumentEntity::ORIENTATION_PORTRAIT,
            $shipment->getId(),
            $context,
        );
    }

    private function createCashOnDeliveryDocument(ShipmentEntity $shipment, stdClass $shipmentData, string $labelDocumentFileNameSuffix, Context $context): void
    {
        $this->saveDocument(
            $shipmentData->codLabel,
            sprintf('cash-on-delivery-document-dhl%s', $labelDocumentFileNameSuffix),
            OtherDocumentType::TECHNICAL_NAME,
            PageFormat::createDinPageFormat('A4'),
            DocumentEntity::ORIENTATION_PORTRAIT,
            $shipment->getId(),
            $context,
        );
    }

    private function saveDocument(
        stdClass $document,
        string $fileNameWithoutExtension,
        string $documentTypeTechnicalName,
        PageFormat $pageFormat,
        string $orientation,
        string $shipmentId,
        Context $context,
    ): string {
        return $this->documentContentsService->saveStringAsDocument(
            base64_decode($document->b64),
            $context,
            [
                'fileName' => sprintf('%s.pdf', $fileNameWithoutExtension),
                'mimeType' => 'application/pdf',
                'orientation' => $orientation,
                'documentTypeTechnicalName' => $documentTypeTechnicalName,
                'pageFormat' => $pageFormat,
                'extensions' => [
                    'pickwareShippingShipments' => [
                        [
                            'id' => $shipmentId,
                        ],
                    ],
                ],
            ],
        );
    }

    private static function createLabelError(string $dhlErrorMessage): JsonApiError
    {
        $helpcenterArticle = DhlHelpcenterArticle::forDhlErrorMessage($dhlErrorMessage);
        if ($helpcenterArticle === null) {
            return new JsonApiError(['detail' => $dhlErrorMessage]);
        }

        return new LocalizableJsonApiError([
            'detail' => $dhlErrorMessage,
            'links' => ShippingErrorLinks::create(helpcenterArticle: $helpcenterArticle),
        ]);
    }
}
