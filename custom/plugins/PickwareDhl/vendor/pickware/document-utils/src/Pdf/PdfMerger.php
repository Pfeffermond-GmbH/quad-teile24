<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentUtils\Pdf;

use InvalidArgumentException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\FpdiException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\StreamReader;

class PdfMerger
{
    /**
     * @var list<resource>
     */
    private array $fileContents = [];

    /**
     * @param resource $stream
     */
    public function add(mixed $stream): void
    {
        if (!is_resource($stream)) {
            throw new InvalidArgumentException('The stream must be a valid resource.');
        }
        $this->fileContents[] = $stream;
    }

    public function merge(): string
    {
        $fpdi = new Fpdi();

        foreach ($this->fileContents as $pdfIndex => $fileContent) {
            try {
                $pageCount = $this->setSourceFile($fpdi, $fileContent);
                for ($pageNr = 1; $pageNr <= $pageCount; $pageNr++) {
                    $template = $fpdi->importPage($pageNr);
                    $size = $fpdi->getTemplateSize($template);
                    $fpdi->AddPage(
                        $size['orientation'],
                        [
                            $size[0], // with
                            $size[1], // height
                        ],
                    );
                    $fpdi->useTemplate($template);
                }
            } catch (FpdiException | PdfCrossReferenceStreamExpanderException $exception) {
                throw PdfMergerException::unreadablePdf($pdfIndex, $exception);
            }
        }

        return $fpdi->Output('', 'S');
    }

    /**
     * @param resource $fileContent
     */
    private function setSourceFile(Fpdi $fpdi, mixed $fileContent): int
    {
        try {
            return $fpdi->setSourceFile($fileContent);
        } catch (CrossReferenceException $exception) {
            if ($exception->getCode() !== CrossReferenceException::COMPRESSED_XREF) {
                throw $exception;
            }
        }

        rewind($fileContent);
        $expandedPdf = (new PdfCrossReferenceStreamExpander())->expand(stream_get_contents($fileContent));

        return $fpdi->setSourceFile(StreamReader::createByString($expandedPdf));
    }
}
