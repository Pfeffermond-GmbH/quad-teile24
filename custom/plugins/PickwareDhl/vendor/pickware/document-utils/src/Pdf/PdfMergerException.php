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

class PdfMergerException extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly int $pdfIndex,
        Throwable $previous,
    ) {
        parent::__construct($message, previous: $previous);
    }

    public static function unreadablePdf(int $pdfIndex, Throwable $previous): self
    {
        return new self(
            sprintf('The PDF document at position \'%d\' could not be read: %s', $pdfIndex, $previous->getMessage()),
            $pdfIndex,
            $previous,
        );
    }
}
