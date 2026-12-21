<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Renderer;

use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;
use Dompdf\Options;
use Pickware\PhpStandardLibrary\Text\PdfPrintableText;
use Shopware\Core\Checkout\Document\Extension\PdfRendererExtension;
use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;
use Shopware\Core\Framework\Extensions\ExtensionDispatcher;

class DomPdfRenderer
{
    public function __construct(
        private readonly ExtensionDispatcher $extensions,
    ) {}

    /**
     * Use this wrapper function to allow other plugins to extend the PDF rendering process.
     * See https://github.com/pickware/shopware-plugins/issues/12331
     */
    public function render(RenderedDocument $document, string $html): string
    {
        return $this->extensions->publish(
            name: PdfRendererExtension::NAME,
            extension: new PdfRendererExtension($document),
            function: fn(RenderedDocument $document) => $this->renderPdf($document, $html),
        );
    }

    private function renderPdf(RenderedDocument $document, string $html): string
    {
        $dompdf = new Dompdf();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $fontDir = getenv('DOMPDF_FONT_DIR');
        if (is_string($fontDir) && $fontDir !== '') {
            $options->set('fontDir', $fontDir);
        }
        $fontCache = getenv('DOMPDF_FONT_CACHE');
        if (is_string($fontCache) && $fontCache !== '') {
            $options->set('fontCache', $fontCache);
        }
        $dompdf->setOptions($options);
        // Read pageSize from the config bag directly so callers may pass custom paper sizes as a
        // [0, 0, widthPt, heightPt] array (Dompdf::setPaper supports both string and array). The typed
        // RenderedDocument::getPageSize() coerces everything to string.
        $pageSize = $document->getConfig()['pageSize'] ?? 'a4';
        $dompdf->setPaper($pageSize, $document->getPageOrientation());

        $dompdf->loadHtml(PdfPrintableText::fold($html));

        $dompdf->render();

        $this->injectPageCount($dompdf);

        return (string) $dompdf->output();
    }

    /**
     * Replace a predefined placeholder with the total page count in the whole PDF document
     */
    private function injectPageCount(Dompdf $dompdf): void
    {
        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $search = $this->insertNullByteBeforeEachCharacter('DOMPDF_PAGE_COUNT_PLACEHOLDER');
        $replace = $this->insertNullByteBeforeEachCharacter((string) $canvas->get_page_count());
        $pdf = $canvas->get_cpdf();

        foreach ($pdf->objects as &$o) {
            if ($o['t'] === 'contents') {
                $o['c'] = str_replace($search, $replace, (string) $o['c']);
            }
        }
    }

    private function insertNullByteBeforeEachCharacter(string $string): string
    {
        return "\u{0000}" . mb_substr(chunk_split($string, 1, "\u{0000}"), 0, -1);
    }
}
