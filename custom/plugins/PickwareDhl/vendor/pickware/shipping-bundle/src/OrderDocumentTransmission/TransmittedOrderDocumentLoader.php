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

use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Shopware\Core\Checkout\Document\Aggregate\DocumentType\DocumentTypeEntity;
use Shopware\Core\Checkout\Document\Aggregate\DocumentTypeTranslation\DocumentTypeTranslationDefinition;
use Shopware\Core\Checkout\Document\Aggregate\DocumentTypeTranslation\DocumentTypeTranslationEntity;
use Shopware\Core\Checkout\Document\DocumentCollection;
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Checkout\Document\DocumentEntity;
use Shopware\Core\Checkout\Document\Service\DocumentGenerator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

class TransmittedOrderDocumentLoader
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly DocumentGenerator $documentGenerator,
    ) {}

    /**
     * Only documents of the shipment's own orders are loaded, so a blueprint cannot reach another order's documents.
     *
     * @return list<TransmittedOrderDocument>
     */
    public function loadOrderDocuments(string $shipmentId, Context $context): array
    {
        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->getByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, ['orders']);
        $orderDocumentIds = $shipment->getShipmentBlueprint()->getOrderDocumentIds();
        if ($orderDocumentIds === []) {
            return [];
        }
        $orderIds = $shipment->getOrders()->getIds();
        if ($orderIds === []) {
            throw OrderDocumentTransmissionException::orderDocumentNotFound($orderDocumentIds[0]);
        }

        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(
            DocumentDefinition::class,
            [
                'id' => $orderDocumentIds,
                'orderId' => array_values($orderIds),
            ],
            $context,
            ['documentType'],
        );

        // The DAL cannot assign these to DocumentTypeEntity (wrong collection type), and Shopware 6.6 loads them untyped.
        /** @var EntityCollection<DocumentTypeTranslationEntity> $documentTypeTranslations */
        $documentTypeTranslations = $this->entityManager->findBy(
            DocumentTypeTranslationDefinition::class,
            ['documentTypeId' => array_values($documents->map(fn(DocumentEntity $document) => $document->getDocumentTypeId()))],
            $context,
            ['language.locale'],
        );

        return array_map(
            function(string $orderDocumentId) use ($documents, $documentTypeTranslations, $context): TransmittedOrderDocument {
                $document = $documents->get($orderDocumentId);
                if ($document === null) {
                    throw OrderDocumentTransmissionException::orderDocumentNotFound($orderDocumentId);
                }
                $renderedDocument = $this->documentGenerator->readDocument($orderDocumentId, $context);
                if ($renderedDocument === null) {
                    throw OrderDocumentTransmissionException::orderDocumentHasNoFile($orderDocumentId);
                }

                return new TransmittedOrderDocument(
                    orderDocumentId: $orderDocumentId,
                    documentTypeTechnicalName: $document->getDocumentType()->getTechnicalName(),
                    fileName: $renderedDocument->getName(),
                    mimeType: $renderedDocument->getContentType(),
                    content: $renderedDocument->getContent(),
                    documentTypeName: self::getDocumentTypeName($document->getDocumentType(), $documentTypeTranslations),
                );
            },
            $orderDocumentIds,
        );
    }

    /**
     * @param EntityCollection<DocumentTypeTranslationEntity> $documentTypeTranslations
     */
    private static function getDocumentTypeName(
        DocumentTypeEntity $documentType,
        EntityCollection $documentTypeTranslations,
    ): TranslatedText {
        $findName = fn(string $localeCode): ?string => $documentTypeTranslations->firstWhere(
            fn(DocumentTypeTranslationEntity $translation) => $translation->getDocumentTypeId() === $documentType->getId()
                && $translation->getLanguage()?->getLocale()?->getCode() === $localeCode,
        )?->getName();

        return new TranslatedText(
            german: $findName('de-DE') ?? $documentType->getTechnicalName(),
            english: $findName('en-GB') ?? $documentType->getTechnicalName(),
        );
    }
}
