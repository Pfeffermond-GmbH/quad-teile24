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

use RuntimeException;
use Throwable;

class PdfCrossReferenceStreamExpanderException extends RuntimeException
{
    public static function encryptedPdf(): self
    {
        return new self('Encrypted PDF documents cannot be expanded.');
    }

    public static function noStartXref(): self
    {
        return new self('The PDF document contains no \'startxref\' offset.');
    }

    public static function noPdfHeader(): self
    {
        return new self('The PDF document contains no \'%PDF-\' header.');
    }

    public static function noRoot(): self
    {
        return new self('The PDF document\'s trailer contains no \'Root\' entry.');
    }

    public static function noObjects(): self
    {
        return new self('The PDF document contains no objects.');
    }

    public static function invalidCrossReferenceSection(int $offset): self
    {
        return new self(sprintf('The PDF document contains no valid cross-reference section at offset \'%d\'.', $offset));
    }

    public static function objectNotFound(int $objectNumber): self
    {
        return new self(sprintf('The PDF document\'s object \'%d\' could not be found.', $objectNumber));
    }

    public static function invalidDictionary(int $offset): self
    {
        return new self(sprintf('The PDF document contains no valid dictionary at offset \'%d\'.', $offset));
    }

    public static function invalidStream(int $offset): self
    {
        return new self(sprintf('The PDF document contains no valid stream at offset \'%d\'.', $offset));
    }

    public static function unsupportedFilter(string $filter): self
    {
        return new self(sprintf('The PDF stream filter \'%s\' is not supported.', $filter));
    }

    public static function undecodableStream(Throwable $previous): self
    {
        return new self('A PDF stream could not be decompressed.', previous: $previous);
    }

    public static function unsupportedPredictor(int $predictor): self
    {
        return new self(sprintf('The PDF stream predictor \'%d\' is not supported.', $predictor));
    }
}
