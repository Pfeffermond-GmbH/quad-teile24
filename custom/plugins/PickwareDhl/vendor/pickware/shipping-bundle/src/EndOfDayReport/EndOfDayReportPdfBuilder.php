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
use DateTimeInterface;
use Pickware\DocumentBundle\Renderer\DocumentTemplateRenderer;
use Pickware\DocumentBundle\Renderer\DomPdfRenderer;
use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;
use Shopware\Core\Framework\Context;

/**
 * Renders the carrier-agnostic end-of-day-report PDF.
 *
 * Adapters that want a uniform report layout can call this builder with a list of normalized
 * `EndOfDayReportShipmentEntry` instances. The result is the raw PDF byte string which the
 * adapter wraps in an `EndOfDayReportPdf` and adds to `EndOfDayReportResult::pdfs`.
 *
 * Adapters whose carrier API already returns a fully rendered PDF do not need to use this
 * builder and can pass their carrier-provided PDF through unchanged.
 */
class EndOfDayReportPdfBuilder
{
    public const DOCUMENT_TEMPLATE_FILE = '@PickwareShipping/documents/end-of-day-report.html.twig';

    public function __construct(
        private readonly DocumentTemplateRenderer $documentTemplateRenderer,
        private readonly DomPdfRenderer $pdfRenderer,
    ) {}

    public function buildPdf(
        EndOfDayReportShipmentEntryCollection $shipments,
        string $carrierName,
        DateTimeInterface $fromDate,
        DateTimeInterface $toDate,
        string $languageId,
        Context $context,
    ): string {
        $html = $this->documentTemplateRenderer->render(
            self::DOCUMENT_TEMPLATE_FILE,
            [
                'carrierName' => $carrierName,
                'shipments' => $shipments,
                'fromDate' => $fromDate,
                'toDate' => $toDate,
                'generatedAt' => new DateTimeImmutable(),
            ],
            $languageId,
            $context,
        );

        $renderedDocument = new RenderedDocument(
            name: sprintf(
                '%s-end-of-day-report-%s-%s',
                $carrierName,
                $fromDate->format('Y-m-d'),
                $toDate->format('Y-m-d'),
            ),
            fileExtension: 'pdf',
        );

        return $this->pdfRenderer->render($renderedDocument, $html);
    }
}
