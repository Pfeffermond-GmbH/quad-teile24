<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport;

use DateTimeImmutable;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\DocumentContentsService;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\EndOfDayReport\Model\EndOfDayReportDefinition;
use Pickware\ShippingBundle\EndOfDayReport\Model\EndOfDayReportEntity;
use Pickware\ShippingBundle\EndOfDayReport\Model\EndOfDayReportStatus;
use Pickware\ShippingBundle\Installation\Documents\EndOfDayReportDocumentType;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

class EndOfDayReportService
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
        private readonly DocumentContentsService $documentContentsService,
    ) {}

    /**
     * @throws EndOfDayReportException
     */
    public function generate(
        string $carrierTechnicalName,
        DateTimeImmutable $fromDate,
        DateTimeImmutable $toDate,
        Context $context,
    ): EndOfDayReportEntity {
        if ($toDate < $fromDate) {
            throw EndOfDayReportException::invalidDateRange();
        }
        if (
            !$this->carrierAdapterRegistry->hasCarrierAdapter($carrierTechnicalName)
            || !$this->carrierAdapterRegistry->hasEndOfDayReportCapability($carrierTechnicalName)
        ) {
            throw EndOfDayReportException::carrierNotCapable($carrierTechnicalName);
        }

        $capability = $this->carrierAdapterRegistry->getEndOfDayReportCapability($carrierTechnicalName);
        $result = $capability->generateEndOfDayReport($fromDate, $toDate, $context);

        $documentPayloads = [];
        foreach ($result->pdfs as $position => $pdf) {
            $pdfDocumentId = $this->documentContentsService->saveStringAsDocument(
                $pdf->contents,
                $context,
                [
                    'documentTypeTechnicalName' => EndOfDayReportDocumentType::TECHNICAL_NAME,
                    'mimeType' => 'application/pdf',
                    'fileName' => $pdf->fileName,
                ],
            );
            $documentPayloads[] = [
                'id' => Uuid::randomHex(),
                'fileName' => $pdf->fileName,
                'position' => $position,
                'pdfDocumentId' => $pdfDocumentId,
            ];
        }

        $reportId = Uuid::randomHex();
        $this->entityManager->create(EndOfDayReportDefinition::class, [
            [
                'id' => $reportId,
                'carrierTechnicalName' => $carrierTechnicalName,
                'fromDate' => $fromDate,
                'toDate' => $toDate,
                'status' => $this->determineStatus($result)->value,
                'confirmedShipmentCount' => $result->confirmedShipmentNumbers !== null ? count($result->confirmedShipmentNumbers) : null,
                'errors' => $result->errors ?: null,
                'createdById' => $this->extractUserId($context),
                'documents' => $documentPayloads,
            ],
        ], $context);

        /** @var EndOfDayReportEntity $entity */
        $entity = $this->entityManager->findByPrimaryKey(
            EndOfDayReportDefinition::class,
            $reportId,
            $context,
            ['documents'],
        );

        return $entity;
    }

    private function determineStatus(EndOfDayReportResult $result): EndOfDayReportStatus
    {
        if ($result->isEmpty()) {
            return EndOfDayReportStatus::Empty;
        }
        if (!$result->hasConfirmedShipments() && $result->hasFailures()) {
            return EndOfDayReportStatus::Failed;
        }
        if ($result->hasFailures()) {
            return EndOfDayReportStatus::Partial;
        }

        return EndOfDayReportStatus::Success;
    }

    private function extractUserId(Context $context): ?string
    {
        $source = $context->getSource();

        return $source instanceof AdminApiSource ? $source->getUserId() : null;
    }
}
