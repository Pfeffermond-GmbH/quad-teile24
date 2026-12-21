<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport\Controller;

use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportException;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportService;
use Pickware\ShippingBundle\EndOfDayReport\Model\EndOfDayReportDocumentEntity;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class EndOfDayReportController
{
    public function __construct(
        private readonly EndOfDayReportService $endOfDayReportService,
    ) {}

    #[Route(
        path: '/api/_action/pickware-shipping/end-of-day-report/generate',
        name: 'api.action.pickware-shipping.end-of-day-report.generate',
        defaults: ['_acl' => ['pickware_shipping_end_of_day_report:create']],
        methods: ['POST'],
    )]
    public function generate(
        #[MapRequestPayload] GenerateEndOfDayReportRequest $payload,
        Context $context,
    ): Response {
        try {
            $report = $this->endOfDayReportService->generate(
                $payload->carrierTechnicalName,
                $payload->fromDate,
                $payload->toDate,
                $context,
            );
        } catch (EndOfDayReportException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        $documents = $report->getDocuments();

        return new JsonResponse([
            'reportId' => $report->getId(),
            'status' => $report->getStatus(),
            'confirmedShipmentCount' => $report->getConfirmedShipmentCount(),
            'errors' => $report->getErrors() ?? [],
            'documents' => $documents === null ? [] : array_values(array_map(
                static fn(EndOfDayReportDocumentEntity $document): array => [
                    'id' => $document->getId(),
                    'fileName' => $document->getFileName(),
                    'position' => $document->getPosition(),
                    'pdfDocumentId' => $document->getPdfDocumentId(),
                ],
                $documents->getElements(),
            )),
        ]);
    }
}
