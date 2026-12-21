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

use GuzzleHttp\Client;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\Api\DhlApiClientException;
use Pickware\PickwareDhl\Api\Requests\UploadCustomsDocumentRequest;
use Pickware\PickwareDhl\Api\Shipment;
use Pickware\ShippingBundle\OrderDocumentTransmission\CommercialInvoiceOrderDocumentType;
use Pickware\ShippingBundle\OrderDocumentTransmission\CustomsDocumentType;
use Pickware\ShippingBundle\OrderDocumentTransmission\TransmittedOrderDocumentLoader;
use Shopware\Core\Framework\Context;

class DhlOrderDocumentAttacher
{
    // DHL expects a commercial invoice, which Shopware's invoice is not.
    public const TRANSMITTABLE_ORDER_DOCUMENT_TYPE_TECHNICAL_NAMES = [
        CustomsDocumentType::TECHNICAL_NAME,
        CommercialInvoiceOrderDocumentType::TECHNICAL_NAME,
    ];
    private const MAX_ORDER_DOCUMENT_COUNT = 1;

    public function __construct(
        private readonly TransmittedOrderDocumentLoader $transmittedOrderDocumentLoader,
    ) {}

    /**
     * @param Shipment[] $dhlShipments
     */
    public function attachOrderDocuments(
        array $dhlShipments,
        DhlShipmentConfig $dhlShipmentConfig,
        string $shipmentId,
        Client $dhlParcelDeApiClient,
        Context $context,
    ): void {
        $orderDocuments = $this->transmittedOrderDocumentLoader->loadOrderDocuments($shipmentId, $context);
        if ($orderDocuments === []) {
            if ($dhlShipmentConfig->isPaperlessCustomsEnabled()) {
                throw DhlAdapterException::paperlessCustomsRequiresOrderDocument();
            }

            return;
        }
        if (!$dhlShipmentConfig->isPaperlessCustomsEnabled()) {
            throw DhlAdapterException::orderDocumentsRequirePaperlessCustoms();
        }
        if (count($orderDocuments) > self::MAX_ORDER_DOCUMENT_COUNT) {
            throw DhlAdapterException::tooManyOrderDocuments(self::MAX_ORDER_DOCUMENT_COUNT);
        }
        $orderDocument = $orderDocuments[0];
        if (!in_array($orderDocument->getDocumentTypeTechnicalName(), self::TRANSMITTABLE_ORDER_DOCUMENT_TYPE_TECHNICAL_NAMES, true)) {
            throw DhlAdapterException::orderDocumentTypeNotTransmittable($orderDocument);
        }
        // DHL links an upload to a single shipment only, so every parcel gets its own upload.
        foreach ($dhlShipments as $dhlShipment) {
            try {
                $response = $dhlParcelDeApiClient->send(new UploadCustomsDocumentRequest(
                    fileName: $orderDocument->getFileName(),
                    mimeType: $orderDocument->getMimeType(),
                    content: $orderDocument->getContent(),
                ));
            } catch (DhlApiClientException $exception) {
                throw DhlAdapterException::orderDocumentUploadFailed($orderDocument->getFileName(), $exception);
            }
            $dhlShipment->attachCustomsDocuments(Json::decodeToObject((string) $response->getBody())->batchId);
        }
    }
}
